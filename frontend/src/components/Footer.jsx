import { Brand, Icon, linkProps } from './ui.jsx';

export default function Footer({ content, onService }) {
  const { settings, nav, services, social } = content;
  const contacts = [
    ['phone-outline', settings.phone, `tel:${settings.phone.replace(/[^+\d]/g, '')}`],
    ['email-outline', settings.email, `mailto:${settings.email}`],
    ['location-outline', settings.address, settings.map_link],
  ];
  const showContact = content.sections.some((section) => section.section_key === 'contact');
  return (
    <footer className="site-footer">
      <svg className="footer-curve" viewBox="0 0 1440 140" preserveAspectRatio="none" aria-hidden="true"><path d="M0 0c350 45 650 125 1000 125 200 0 340-35 440-91v106H0z" fill="var(--gold-light)" /><path d="M0 39c350 46 650 99 1000 99 200 0 340-26 440-76v78H0z" fill="var(--navy)" /></svg>
      <div className="footer-body">
        <div className="footer-grid" data-reveal>
          <div className="footer-about">
            <Brand settings={settings} alt={settings.footer_logo_alt} />
            {settings.footer_tagline && <p className="tagline">{settings.footer_tagline}</p>}
            {settings.footer_about && <p className="footer-text">{settings.footer_about}</p>}
            <ul>{contacts.map(([icon, text, url]) => <li key={icon}><span className="ring"><Icon name={icon} size={18} /></span>{url ? <a {...linkProps(url)}>{text}</a> : text}</li>)}</ul>
          </div>
          <nav aria-label={settings.footer_links_title}>
            <h2>{settings.footer_links_title}</h2>
            <ul>{nav.filter((link) => link.location === 'footer').map((link) => <li key={link.id}><a {...linkProps(link.url)}><Icon name="_right" size={18} />{link.label}</a></li>)}</ul>
          </nav>
          <nav aria-label={settings.footer_services_title}>
            <h2>{settings.footer_services_title}</h2>
            <ul>{services.map((item) => <li key={item.id}><a href={showContact ? '#contact' : '#services'} onClick={() => showContact && onService(item.title)}><Icon name="_right" size={18} />{item.title}</a></li>)}</ul>
          </nav>
          {social.length > 0 && (
            <div>
              <h2>{settings.footer_social_title}</h2>
              <ul className="social">{social.map((item) => <li key={item.id}><a {...linkProps(item.url)} aria-label={item.label}><span className="ring"><Icon name={item.icon} size={16} /></span></a></li>)}</ul>
            </div>
          )}
        </div>
        <div className="copyright">
          <p>{settings.copyright}</p>
          {settings.credit_text && (settings.credit_link ? <a {...linkProps(settings.credit_link)}>{settings.credit_text}</a> : <p>{settings.credit_text}</p>)}
        </div>
      </div>
    </footer>
  );
}
