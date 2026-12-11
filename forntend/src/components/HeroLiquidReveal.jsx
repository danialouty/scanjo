import { useEffect, useRef } from 'react'
import * as THREE from 'three'

const fullscreenVertexShader = `
  varying vec2 vUv;
  void main() {
    vUv = uv;
    gl_Position = vec4(position.xy, 0.0, 1.0);
  }
`

const velocityFragmentShader = `
  precision highp float;
  varying vec2 vUv;
  uniform sampler2D uVelocity;
  uniform vec2 uPointer;
  uniform vec2 uImpulse;
  uniform float uDt;
  uniform float uAspect;
  uniform float uRadius;
  uniform float uDissipation;

  void main() {
    vec2 velocity = texture2D(uVelocity, vUv).xy;
    vec2 backtrace = clamp(vUv - velocity * uDt, vec2(0.001), vec2(0.999));
    velocity = texture2D(uVelocity, backtrace).xy * uDissipation;

    vec2 delta = (vUv - uPointer) * vec2(uAspect, 1.0);
    float splat = exp(-dot(delta, delta) / (uRadius * uRadius));
    vec2 swirl = vec2(-delta.y, delta.x) * length(uImpulse) * 0.24;
    velocity += (uImpulse + swirl) * splat;
    gl_FragColor = vec4(velocity, 0.0, 1.0);
  }
`

const densityFragmentShader = `
  precision highp float;
  varying vec2 vUv;
  uniform sampler2D uDensity;
  uniform sampler2D uVelocity;
  uniform vec2 uPointer;
  uniform float uDt;
  uniform float uAspect;
  uniform float uRadius;
  uniform float uStrength;
  uniform float uDissipation;

  void main() {
    vec2 velocity = texture2D(uVelocity, vUv).xy;
    vec2 backtrace = clamp(vUv - velocity * uDt, vec2(0.001), vec2(0.999));
    float density = texture2D(uDensity, backtrace).r * uDissipation;

    vec2 delta = (vUv - uPointer) * vec2(uAspect, 1.0);
    float splat = exp(-dot(delta, delta) / (uRadius * uRadius));
    density = max(density, splat * uStrength);
    gl_FragColor = vec4(density, 0.0, 0.0, 1.0);
  }
`

const divergenceFragmentShader = `
  precision highp float;
  varying vec2 vUv;
  uniform sampler2D uVelocity;
  uniform vec2 uTexel;

  void main() {
    vec2 left = texture2D(uVelocity, vUv - vec2(uTexel.x, 0.0)).xy;
    vec2 right = texture2D(uVelocity, vUv + vec2(uTexel.x, 0.0)).xy;
    vec2 bottom = texture2D(uVelocity, vUv - vec2(0.0, uTexel.y)).xy;
    vec2 top = texture2D(uVelocity, vUv + vec2(0.0, uTexel.y)).xy;
    float divergence = (right.x - left.x) / (2.0 * uTexel.x)
                     + (top.y - bottom.y) / (2.0 * uTexel.y);
    gl_FragColor = vec4(divergence, 0.0, 0.0, 1.0);
  }
`

const pressureFragmentShader = `
  precision highp float;
  varying vec2 vUv;
  uniform sampler2D uPressure;
  uniform sampler2D uDivergence;
  uniform vec2 uTexel;

  void main() {
    float left = texture2D(uPressure, vUv - vec2(uTexel.x, 0.0)).r;
    float right = texture2D(uPressure, vUv + vec2(uTexel.x, 0.0)).r;
    float bottom = texture2D(uPressure, vUv - vec2(0.0, uTexel.y)).r;
    float top = texture2D(uPressure, vUv + vec2(0.0, uTexel.y)).r;
    float divergence = texture2D(uDivergence, vUv).r;
    float dx2 = uTexel.x * uTexel.x;
    float dy2 = uTexel.y * uTexel.y;
    float pressure = ((left + right) * dy2 + (bottom + top) * dx2
                    - divergence * dx2 * dy2) / (2.0 * (dx2 + dy2));
    gl_FragColor = vec4(pressure, 0.0, 0.0, 1.0);
  }
`

const projectFragmentShader = `
  precision highp float;
  varying vec2 vUv;
  uniform sampler2D uVelocity;
  uniform sampler2D uPressure;
  uniform vec2 uTexel;

  void main() {
    vec2 velocity = texture2D(uVelocity, vUv).xy;
    float left = texture2D(uPressure, vUv - vec2(uTexel.x, 0.0)).r;
    float right = texture2D(uPressure, vUv + vec2(uTexel.x, 0.0)).r;
    float bottom = texture2D(uPressure, vUv - vec2(0.0, uTexel.y)).r;
    float top = texture2D(uPressure, vUv + vec2(0.0, uTexel.y)).r;
    velocity -= vec2((right - left) / (2.0 * uTexel.x), (top - bottom) / (2.0 * uTexel.y));
    gl_FragColor = vec4(velocity, 0.0, 1.0);
  }
`

const revealFragmentShader = `
  precision highp float;
  varying vec2 vUv;
  uniform sampler2D uDensity;
  uniform sampler2D uImage;
  uniform vec2 uResolution;
  uniform vec2 uImageSize;

  void main() {
    float density = texture2D(uDensity, vUv).r;
    float reveal = smoothstep(0.10, 0.34, density);

    float viewAspect = uResolution.x / uResolution.y;
    float imageAspect = uImageSize.x / uImageSize.y;
    vec2 imageUv = vUv;
    if (imageAspect > viewAspect) {
      imageUv.x = (vUv.x - 0.5) * (viewAspect / imageAspect) + 0.5;
    } else {
      imageUv.y = (vUv.y - 0.5) * (imageAspect / viewAspect) + 0.5;
    }

    vec4 imageColor = texture2D(uImage, imageUv);
    float imageLight = dot(imageColor.rgb, vec3(0.299, 0.587, 0.114));
    float flow = smoothstep(0.10, 0.72, density);
    vec3 deepBlue = vec3(0.113725, 0.305882, 0.847059);
    vec3 royalBlue = vec3(0.145098, 0.388235, 0.921569);
    vec3 lightBlue = vec3(0.376471, 0.647059, 0.980392);
    vec3 blueInk = mix(deepBlue, royalBlue, smoothstep(0.10, 0.38, density));
    blueInk = mix(blueInk, lightBlue, flow * 0.34 + imageLight * 0.18);
    float sheen = smoothstep(0.14, 0.32, density) * (1.0 - smoothstep(0.55, 0.88, density));
    blueInk = mix(blueInk, vec3(0.85, 0.93, 1.0), sheen * 0.16);
    float liquidAlpha = reveal * mix(0.72, 0.88, flow);
    vec3 liquidColor = mix(blueInk, imageColor.rgb, 0.18);
    gl_FragColor = vec4(mix(vec3(1.0), liquidColor, liquidAlpha), 1.0);
  }
`

function createTarget(width, height) {
  const target = new THREE.WebGLRenderTarget(width, height, {
    minFilter: THREE.LinearFilter,
    magFilter: THREE.LinearFilter,
    format: THREE.RGBAFormat,
    type: THREE.HalfFloatType,
    wrapS: THREE.ClampToEdgeWrapping,
    wrapT: THREE.ClampToEdgeWrapping,
    depthBuffer: false,
    stencilBuffer: false,
    generateMipmaps: false,
  })
  target.texture.colorSpace = THREE.NoColorSpace
  return target
}

function clamp(value, min, max) {
  return Math.min(max, Math.max(min, value))
}

export default function HeroLiquidReveal({ children }) {
  const surfaceRef = useRef(null)
  const canvasRef = useRef(null)
  const fallbackRef = useRef(null)
  const simulationRef = useRef(null)
  const pointerRef = useRef({ x: 0.5, y: 0.5, previousX: null, previousY: null, previousTime: 0 })

  useEffect(() => {
    const surface = surfaceRef.current
    const canvas = canvasRef.current
    if (!surface || !canvas || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return undefined

    let renderer
    let imageTexture
    let resizeObserver
    let frameId = 0
    let imageLoaded = false
    let disposed = false
    let lastFrame = 0
    let lastInputTime = 0
    let pendingImpulse = new THREE.Vector2()
    let pendingSplat = { radius: 0.055, strength: 0 }
    let velocityTargets = []
    let densityTargets = []
  let pressureTargets = []
  let divergenceTarget
    let velocityRead = 0
    let densityRead = 0
  let pressureRead = 0
    let width = 1
    let height = 1
    let simulationWidth = 1
    let simulationHeight = 1

    const scene = new THREE.Scene()
    const camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0, 1)
    const geometry = new THREE.PlaneGeometry(2, 2)
    const quad = new THREE.Mesh(geometry, null)
    scene.add(quad)

    const velocityMaterial = new THREE.ShaderMaterial({
      vertexShader: fullscreenVertexShader,
      fragmentShader: velocityFragmentShader,
      uniforms: {
        uVelocity: { value: null },
        uPointer: { value: new THREE.Vector2(0.5, 0.5) },
        uImpulse: { value: new THREE.Vector2() },
        uDt: { value: 1 / 60 },
        uAspect: { value: 1 },
        uRadius: { value: 0.055 },
        uDissipation: { value: 0.985 },
      },
      depthTest: false,
      depthWrite: false,
    })

    const densityMaterial = new THREE.ShaderMaterial({
      vertexShader: fullscreenVertexShader,
      fragmentShader: densityFragmentShader,
      uniforms: {
        uDensity: { value: null },
        uVelocity: { value: null },
        uPointer: { value: new THREE.Vector2(0.5, 0.5) },
        uDt: { value: 1 / 60 },
        uAspect: { value: 1 },
        uRadius: { value: 0.055 },
        uStrength: { value: 0 },
        uDissipation: { value: 0.986 },
      },
      depthTest: false,
      depthWrite: false,
    })

    const divergenceMaterial = new THREE.ShaderMaterial({
      vertexShader: fullscreenVertexShader,
      fragmentShader: divergenceFragmentShader,
      uniforms: {
        uVelocity: { value: null },
        uTexel: { value: new THREE.Vector2(1, 1) },
      },
      depthTest: false,
      depthWrite: false,
    })

    const pressureMaterial = new THREE.ShaderMaterial({
      vertexShader: fullscreenVertexShader,
      fragmentShader: pressureFragmentShader,
      uniforms: {
        uPressure: { value: null },
        uDivergence: { value: null },
        uTexel: { value: new THREE.Vector2(1, 1) },
      },
      depthTest: false,
      depthWrite: false,
    })

    const projectMaterial = new THREE.ShaderMaterial({
      vertexShader: fullscreenVertexShader,
      fragmentShader: projectFragmentShader,
      uniforms: {
        uVelocity: { value: null },
        uPressure: { value: null },
        uTexel: { value: new THREE.Vector2(1, 1) },
      },
      depthTest: false,
      depthWrite: false,
    })

    const revealMaterial = new THREE.ShaderMaterial({
      vertexShader: fullscreenVertexShader,
      fragmentShader: revealFragmentShader,
      uniforms: {
        uDensity: { value: null },
        uImage: { value: null },
        uResolution: { value: new THREE.Vector2(1, 1) },
        uImageSize: { value: new THREE.Vector2(1, 1) },
      },
      depthTest: false,
      depthWrite: false,
    })

    function clearTargets(targets) {
      if (!renderer) return
      for (const target of targets) {
        renderer.setRenderTarget(target)
        renderer.clear(true, true, true)
      }
      renderer.setRenderTarget(null)
    }

    function resize() {
      const bounds = surface.getBoundingClientRect()
      width = Math.max(1, bounds.width)
      height = Math.max(1, bounds.height)
      if (renderer) {
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5))
        renderer.setSize(width, height, false)
      }

      const pixelRatio = Math.min(window.devicePixelRatio || 1, 1.5)
      const scale = Math.min(0.65, 900 / Math.max(width * pixelRatio, height * pixelRatio))
      simulationWidth = Math.max(2, Math.floor(width * pixelRatio * scale))
      simulationHeight = Math.max(2, Math.floor(height * pixelRatio * scale))

      if (renderer) {
        velocityTargets.forEach((target) => target.dispose())
        densityTargets.forEach((target) => target.dispose())
        pressureTargets.forEach((target) => target.dispose())
        divergenceTarget?.dispose()
        velocityTargets = [createTarget(simulationWidth, simulationHeight), createTarget(simulationWidth, simulationHeight)]
        densityTargets = [createTarget(simulationWidth, simulationHeight), createTarget(simulationWidth, simulationHeight)]
        pressureTargets = [createTarget(simulationWidth, simulationHeight), createTarget(simulationWidth, simulationHeight)]
        divergenceTarget = createTarget(simulationWidth, simulationHeight)
        velocityRead = 0
        densityRead = 0
        pressureRead = 0
        clearTargets([...velocityTargets, ...densityTargets, ...pressureTargets, divergenceTarget])
        revealMaterial.uniforms.uResolution.value.set(width, height)
        velocityMaterial.uniforms.uAspect.value = width / height
        densityMaterial.uniforms.uAspect.value = width / height
        const texel = new THREE.Vector2(1 / simulationWidth, 1 / simulationHeight)
        divergenceMaterial.uniforms.uTexel.value.copy(texel)
        pressureMaterial.uniforms.uTexel.value.copy(texel)
        projectMaterial.uniforms.uTexel.value.copy(texel)
      }
    }

    function renderPass(material, target) {
      quad.material = material
      renderer.setRenderTarget(target)
      renderer.render(scene, camera)
    }

    function animate(now) {
      if (disposed || !renderer) return
      const dt = clamp(lastFrame ? (now - lastFrame) / 1000 : 1 / 60, 1 / 120, 1 / 30)
      lastFrame = now

      const velocityWrite = 1 - velocityRead
      velocityMaterial.uniforms.uVelocity.value = velocityTargets[velocityRead].texture
      velocityMaterial.uniforms.uPointer.value.set(pointerRef.current.x, pointerRef.current.y)
      velocityMaterial.uniforms.uImpulse.value.copy(pendingImpulse)
      velocityMaterial.uniforms.uDt.value = dt
      velocityMaterial.uniforms.uRadius.value = pendingSplat.radius
      velocityMaterial.uniforms.uDissipation.value = Math.pow(0.985, dt * 60)
      renderPass(velocityMaterial, velocityTargets[velocityWrite])
      velocityRead = velocityWrite

      divergenceMaterial.uniforms.uVelocity.value = velocityTargets[velocityRead].texture
      renderPass(divergenceMaterial, divergenceTarget)

      clearTargets(pressureTargets)
      pressureRead = 0
      for (let iteration = 0; iteration < 6; iteration += 1) {
        const pressureWrite = 1 - pressureRead
        pressureMaterial.uniforms.uPressure.value = pressureTargets[pressureRead].texture
        pressureMaterial.uniforms.uDivergence.value = divergenceTarget.texture
        renderPass(pressureMaterial, pressureTargets[pressureWrite])
        pressureRead = pressureWrite
      }

      const projectedVelocityWrite = 1 - velocityRead
      projectMaterial.uniforms.uVelocity.value = velocityTargets[velocityRead].texture
      projectMaterial.uniforms.uPressure.value = pressureTargets[pressureRead].texture
      renderPass(projectMaterial, velocityTargets[projectedVelocityWrite])
      velocityRead = projectedVelocityWrite

      const densityWrite = 1 - densityRead
      densityMaterial.uniforms.uDensity.value = densityTargets[densityRead].texture
      densityMaterial.uniforms.uVelocity.value = velocityTargets[velocityRead].texture
      densityMaterial.uniforms.uPointer.value.set(pointerRef.current.x, pointerRef.current.y)
      densityMaterial.uniforms.uDt.value = dt
      densityMaterial.uniforms.uRadius.value = pendingSplat.radius
      densityMaterial.uniforms.uStrength.value = pendingSplat.strength
      densityMaterial.uniforms.uDissipation.value = Math.pow(0.986, dt * 60)
      renderPass(densityMaterial, densityTargets[densityWrite])
      densityRead = densityWrite

      renderer.setRenderTarget(null)
      renderer.setClearColor(0xffffff, 1)
      renderer.clear(true, false, false)
      if (imageLoaded) {
        revealMaterial.uniforms.uDensity.value = densityTargets[densityRead].texture
        quad.material = revealMaterial
        renderer.render(scene, camera)
      }
      renderer.setClearColor(0x000000, 0)

      pendingImpulse.set(0, 0)
      pendingSplat.strength = 0
      if (now - lastInputTime < 1800) frameId = requestAnimationFrame(animate)
      else frameId = 0
    }

    try {
      renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: false, powerPreference: 'high-performance', preserveDrawingBuffer: true })
      renderer.setClearColor(0x000000, 0)
      renderer.outputColorSpace = THREE.SRGBColorSpace
      resize()

      imageTexture = new THREE.TextureLoader().load(
        '/scanjo/images/mri.jpg',
        (texture) => {
          if (disposed) return
          texture.colorSpace = THREE.SRGBColorSpace
          texture.minFilter = THREE.LinearFilter
          texture.magFilter = THREE.LinearFilter
          revealMaterial.uniforms.uImage.value = texture
          revealMaterial.uniforms.uImageSize.value.set(texture.image.width, texture.image.height)
          imageLoaded = true
        },
        undefined,
        () => { imageLoaded = false },
      )

      resizeObserver = new ResizeObserver(resize)
      resizeObserver.observe(surface)
      simulationRef.current = { setPointer, resetPointer }
    } catch {
      simulationRef.current = null
      fallbackRef.current?.classList.add('is-available')
    }

    function setPointer(x, y, deltaX = 0, deltaY = 0, elapsed = 16, tap = false) {
      const bounds = surface.getBoundingClientRect()
      const uvX = clamp(x / bounds.width, 0, 1)
      const uvY = clamp(1 - y / bounds.height, 0, 1)
      const dx = deltaX / bounds.width
      const dy = -deltaY / bounds.height
      const speed = Math.hypot(dx, dy) / Math.max(elapsed / 1000, 1 / 240)
      pointerRef.current.x = uvX
      pointerRef.current.y = uvY
      pendingImpulse.set(clamp(dx / Math.max(elapsed / 1000, 1 / 240) * 0.16, -0.9, 0.9), clamp(dy / Math.max(elapsed / 1000, 1 / 240) * 0.16, -0.9, 0.9))
      pendingSplat.radius = clamp(0.045 + speed * 0.009, 0.045, 0.11)
      pendingSplat.strength = tap ? 0.85 : 0.72 + Math.min(speed * 0.12, 0.35)
      lastInputTime = performance.now()

      const fallback = fallbackRef.current
      if (fallback?.classList.contains('is-available')) {
        fallback.style.setProperty('--reveal-x', `${x}px`)
        fallback.style.setProperty('--reveal-y', `${y}px`)
        fallback.classList.add('is-active')
      }
      if (!frameId && renderer) frameId = requestAnimationFrame(animate)
    }

    function resetPointer() {
      const fallback = fallbackRef.current
      fallback?.classList.remove('is-active')
      pointerRef.current.previousX = null
      pointerRef.current.previousY = null
    }

    return () => {
      disposed = true
      resizeObserver?.disconnect()
      cancelAnimationFrame(frameId)
      velocityTargets.forEach((target) => target.dispose())
      densityTargets.forEach((target) => target.dispose())
      pressureTargets.forEach((target) => target.dispose())
      divergenceTarget?.dispose()
      imageTexture?.dispose()
      velocityMaterial.dispose()
      densityMaterial.dispose()
      divergenceMaterial.dispose()
      pressureMaterial.dispose()
      projectMaterial.dispose()
      revealMaterial.dispose()
      geometry.dispose()
      renderer?.dispose()
      simulationRef.current = null
    }
  }, [])

  function updateFromPointer(event, tap = false) {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return
    const bounds = event.currentTarget.getBoundingClientRect()
    const pointer = pointerRef.current
    const x = event.clientX - bounds.left
    const y = event.clientY - bounds.top
    const elapsed = pointer.previousTime ? event.timeStamp - pointer.previousTime : 16
    const deltaX = pointer.previousX === null ? 0 : x - pointer.previousX
    const deltaY = pointer.previousY === null ? 0 : y - pointer.previousY

    simulationRef.current?.setPointer(x, y, deltaX, deltaY, elapsed, tap)
    const fallback = fallbackRef.current
    if (fallback?.classList.contains('is-available')) {
      fallback.style.setProperty('--reveal-x', `${x}px`)
      fallback.style.setProperty('--reveal-y', `${y}px`)
      fallback.classList.add('is-active')
    }
    pointer.previousX = x
    pointer.previousY = y
    pointer.previousTime = event.timeStamp
  }

  function handlePointerLeave() {
    pointerRef.current.previousX = null
    pointerRef.current.previousY = null
    simulationRef.current?.resetPointer()
  }

  return (
    <div
      ref={surfaceRef}
      className="preview-card"
      onPointerMove={(event) => updateFromPointer(event)}
      onPointerDown={(event) => { if (event.pointerType === 'touch') updateFromPointer(event, true) }}
      onPointerLeave={handlePointerLeave}
    >
      <canvas ref={canvasRef} className="hero-fluid-canvas" aria-hidden="true" />
      <div ref={fallbackRef} className="hero-image-fallback" aria-hidden="true" />
      {children}
    </div>
  )
}
