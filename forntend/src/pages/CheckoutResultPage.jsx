import { useEffect, useState } from 'react'
import { Link, useSearchParams } from 'react-router-dom'
import api, { getErrorMessage } from '../api'
import { SiteLayout } from '../components/SiteLayout'

export default function CheckoutResultPage() {
  const [params] = useSearchParams()
  const [state, setState] = useState({ loading: true, error: '', payment: null })
  const sessionId = params.get('session_id')
  const wasCancelled = params.get('cancelled') === '1'

  useEffect(() => {
    let active = true
    async function checkPayment() {
      try {
        if (!sessionId) throw new Error('Missing Stripe checkout session.')
        const { data } = wasCancelled
          ? await api.post('/patient/checkout-cancel', { session_id: sessionId })
          : await api.get('/patient/checkout-status', { params: { session_id: sessionId } })
        if (active) setState({ loading: false, error: '', payment: data })
      } catch (error) {
        if (active) setState({ loading: false, error: getErrorMessage(error, error.message || 'Could not check payment status.'), payment: null })
      }
    }
    checkPayment()
    return () => { active = false }
  }, [sessionId, wasCancelled])

  const paid = state.payment?.status === 'successful'
  const failed = state.payment?.status === 'failed'
  return <SiteLayout><main className="checkout-result-page"><section className="management-card checkout-result-card">
    <span className={`checkout-result-icon${paid ? ' is-paid' : failed ? ' is-failed' : ''}`}><i className={`fa-solid ${paid ? 'fa-check' : failed ? 'fa-xmark' : 'fa-credit-card'}`} /></span>
    <span className="eyebrow">STRIPE TEST CHECKOUT</span>
    <h1>{state.loading ? 'Checking your payment…' : paid ? 'Deposit paid' : failed || wasCancelled ? 'Payment not completed' : 'Payment is processing'}</h1>
    {state.error ? <p role="alert">{state.error}</p> : paid ? <p>Your deposit was received in test mode. Your appointment request is now waiting for the center to confirm.</p> : failed || wasCancelled ? <p>No successful payment was recorded. You can return to the scan page and choose another available time.</p> : <p>We are verifying your payment with Stripe. Please refresh this page in a moment if the status does not update.</p>}
    {state.payment && <strong className="checkout-result-amount">{Number(state.payment.amount).toFixed(3)} {state.payment.currency}</strong>}
    <div><Link className="management-button" to="/patient/profile">View my bookings</Link><Link className="management-secondary" to="/find-scan">Find a scan</Link></div>
  </section></main></SiteLayout>
}
