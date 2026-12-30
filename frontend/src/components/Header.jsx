import { useEffect, useState } from 'react';
import { Brand, Button, Icon, linkProps } from './ui.jsx';

export default function Header({ content }) {
  const { settings, nav } = content;
  const links = nav.filter((link) => link.location === 'header');
  const [open, setOpen] = useState(false);
  const [active, setActive] = useState('#home');

  useEffect(() => {
    const targets = links.map((link) => [link.url, /^#./.test(link.url) && document.getElementById(link.url.slice(1))]).filter(([, element]) => element);
    const update = () => {
      const line = window.innerHeight * 0.35;
      let current = targets[0]?.[0];
      targets.forEach(([url, element]) => { if (element.getBoundingClientRect().top <= line) current = url; });
      if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 4) current = targets.at(-1)?.[0];
      setActive(current);
    };
    update();
    window.addEventListener('scroll', update, { passive: true });
    return () => window.removeEventListener('scroll', update);
  }, [content]);

  useEffect(() => {
    if (!open) return undefined;
    const onKey = (event) => { if (event.key === 'Escape') setOpen(false); };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, [open]);

  return (
    <header className={`site-header ${open ? 'open' : ''}`}>
      <div className="header-row">
        <a href="#home" className="brand-link"><Brand settings={settings} alt={settings.logo_alt} /></a>
        <nav id="menu" aria-label="Main">
          {links.map((link) => (
            <a key={link.id} {...linkProps(link.url)} className={active === link.url ? 'active' : ''} aria-current={active === link.url ? 'true' : undefined} onClick={() => setOpen(false)}>{link.label}</a>
          ))}
        </nav>
        {settings.header_button_text && <Button href={settings.header_button_link} className="btn-gold header-cta">{settings.header_button_text}</Button>}
        <button type="button" className="menu-toggle" aria-expanded={open} aria-controls="menu" aria-label={open ? 'Close menu' : 'Open menu'} onClick={() => setOpen(!open)}><Icon name={open ? '_close' : '_menu'} size={28} /></button>
      </div>
    </header>
  );
}
