<button type="button" id="portal-lang" translate="no" style="background:white;color:#164ba2;border:1px solid #d0dff4;padding:6px 12px;border-radius:20px;white-space:nowrap">English</button>
<script>
(() => {
    const messages = {{ Illuminate\Support\Js::from(json_decode(file_get_contents(resource_path('lang/portal.json')), true)) }};
    const button = document.getElementById('portal-lang');
    const original = new WeakMap();
    const attrs = ['title','placeholder','aria-label','alt'];
    let lang = localStorage.getItem('scanjo-language') === 'en' ? 'en' : 'ar';
    function render(node, field, text, set) {
        const saved = original.get(node) || {};
        const prev = saved[field];
        const value = prev?.output === text ? prev.value : text;
        const key = value.trim();
        const dict = messages[lang];
        let label = Object.hasOwn(dict,key) ? dict[key] : key;
        if (lang === 'ar') {
            label = label.replace(/\bJOD\b/g, 'د.أ').replace(/ · API$/, '');
        } else {
            const units = {'سجل':'record', 'مدير مركز':'center manager', 'مركز':'center'};
            label = label.replace(/^الصفحة (\d+) من (\d+) · (\d+) (سجل|مدير مركز|مركز)$/, (_, page, pages, count, type) =>
                'Page ' + page + ' of ' + pages + ' · ' + count + ' ' + units[type] + (count === '1' ? '' : 's'))
                .replace(/^(.+) ←$/, (all, title) => (dict[title] || title) + ' →');
            label = label.replace(/^أهلًا (.+)، يومك سعيد$/, 'Welcome, $1')
                .replace(/^اختاري (?:رقم )?صفحة من 1 إلى (\d+)\.$/, 'Choose a page from 1 to $1.')
                .replace(/^([^·]+?) · (.+)$/, (all,a,b) => (dict[a] || a) + ' · ' + (dict[b] || b));
        }
        const output = key ? value.replace(key, () => label) : value;
        saved[field] = {value,output};
        original.set(node,saved);
        if (text !== output) set(output);
    }
    function translate(node) {
        if (node.nodeType === 3) {
            if (node.textContent.trim() && !node.parentElement?.closest('script,style,textarea,[translate=no]'))
                render(node,'text',node.nodeValue,t => node.nodeValue=t);
        } else if (node.nodeType === 1 && !node.matches('script,style,[translate=no]')) {
            for (const attr of attrs) if (node.hasAttribute(attr)) render(node,attr,node.getAttribute(attr),t => node.setAttribute(attr,t));
            node.childNodes.forEach(translate);
        }
    }
    function refresh() {
        document.documentElement.lang = lang;
        document.documentElement.dir = lang === 'ar' ? 'rtl' : 'ltr';
        button.textContent = lang === 'ar' ? 'English' : 'العربية';
        translate(document.querySelector('title'));
        translate(document.body);
        document.querySelectorAll('[data-portal-day]').forEach(el => {
            el.textContent = new Intl.DateTimeFormat(lang + '-JO', {weekday:'long',day:'numeric',month:'long',timeZone:'Asia/Amman'}).format(new Date());
        });
        window.dispatchEvent(new CustomEvent('portal-language', {detail:lang}));
    }
    button.onclick = () => {
        lang = lang === 'ar' ? 'en' : 'ar';
        localStorage.setItem('scanjo-language',lang);
        refresh();
    };
    refresh();
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', refresh, {once:true});
    const observer = new MutationObserver(records => records.forEach(r => {
        if (r.type === 'childList') r.addedNodes.forEach(translate);
        else translate(r.target);
    }));
    observer.observe(document.body,{subtree:true,childList:true,characterData:true,attributes:true,attributeFilter:attrs});
})();
</script>
