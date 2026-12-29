import { useEffect, useState } from 'react';
import { Icon, linkProps } from './ui.jsx';

function textColor(hex) {
  const [r, g, b] = [1, 3, 5].map((i) => { const c = parseInt(hex.slice(i, i + 2), 16) / 255; return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4; });
  return 0.2126 * r + 0.7152 * g + 0.0722 * b > 0.18 ? '#0a2240' : '#fff';
}

export default function FloatingIcons({ items }) {
  const [scrolled, setScrolled] = useState(false);
  useEffect(() => {
    const update = () => setScrolled(window.scrollY > 600);
    update();
    window.addEventListener('scroll', update, { passive: true });
    return () => window.removeEventListener('scroll', update);
  }, []);
  return (
    <aside className="floating" aria-label="Quick contact">
      {items.map((item) => (
        <a key={item.id} {...linkProps(item.url)} aria-label={item.label} style={{ background: item.color, color: textColor(item.color) }}><Icon name={item.icon} /><span aria-hidden="true">{item.label}</span></a>
      ))}
      {scrolled && <a className="to-top" href="#home" aria-label="Back to top"><Icon name="_up" size={28} /><span aria-hidden="true">Back to top</span></a>}
    </aside>
  );
}
