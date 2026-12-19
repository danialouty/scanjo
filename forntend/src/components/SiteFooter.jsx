import { Link } from 'react-router-dom'

export default function SiteFooter({ description = 'Care that feels clear. Find your next step with confidence.' }) {
  return (
    <footer className="site-footer" id="site-footer">
      <div className="site-footer-main">
        <div className="site-footer-brand">
          <Link to="/" className="logo">Scan<span>JO</span><i className="fa-solid fa-stethoscope" aria-hidden="true" /></Link>
          <p>{description}</p>
        </div>
        <nav className="site-footer-column" aria-label="Footer navigation">
          <h2>Explore</h2>
          <Link to="/">Home</Link>
          <Link to="/find-scan">Find a scan</Link>
          <Link to="/#about-us">About us</Link>
          <Link to="/#faq">FAQ</Link>
        </nav>
        <div className="site-footer-column site-footer-connect">
          <h2>Connect with us</h2>
          <p>Follow ScanJO for clearer healthcare guidance.</p>
          <div className="site-footer-socials" aria-label="Social media">
            <a href="#site-footer" aria-label="Facebook"><i className="fa-brands fa-facebook" /></a>
            <a href="#site-footer" aria-label="Twitter"><i className="fa-brands fa-twitter" /></a>
            <a href="#site-footer" aria-label="Instagram"><i className="fa-brands fa-instagram" /></a>
          </div>
        </div>
      </div>
      <div className="site-footer-bottom">
        <p>&copy; {new Date().getFullYear()} ScanJO. All rights reserved.</p>
        <a href="#top">Back to top <span aria-hidden="true">↑</span></a>
      </div>
    </footer>
  )
}
