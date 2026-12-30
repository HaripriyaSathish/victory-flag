import icons from '../icons.json';

export function Icon({ name, size = 24 }) {
  const [viewBox, body] = icons[name] || icons.star;
  return <svg viewBox={viewBox} width={size} height={size} fill="currentColor" aria-hidden="true" dangerouslySetInnerHTML={{ __html: body }} />;
}

/** Turns *text* into gold text and new lines into line breaks. */
export function Rich({ text }) {
  let count = 0;
  // Each word is its own element, so headings can appear word by word.
  const words = (part) => part.split(/(\s+)/).map((word, i) => (word.trim() ? <span className="word" key={i} style={{ '--word': count++ }}>{word}</span> : word));
  return text.split('\n').map((line, row) => (
    <span className="line" key={row}>
      {line.split(/(\*[^*]+\*)/).map((part, i) => (/^\*[^*]+\*$/.test(part) ? <em key={i}>{words(part.slice(1, -1))}</em> : words(part)))}
      {' '}
    </span>
  ));
}

export function Eyebrow({ text, variant = '' }) {
  return text ? <p className={`eyebrow ${variant}`}><span>{text}</span></p> : null;
}

export function SectionHead({ section, dash = true }) {
  return (
    <header className="section-head" data-reveal>
      <Eyebrow text={section.eyebrow} />
      <h2><Rich text={section.title} /></h2>
      {section.subtitle && <p className="lead">{section.subtitle}</p>}
      {dash && <span className="dash" />}
    </header>
  );
}

/** A section's background picture. Its description is read aloud when there is one. */
export function picture({ image, image_alt: alt }) {
  return image ? { style: { backgroundImage: `url("/${image}")` }, ...(alt && { role: 'img', 'aria-label': alt }) } : {};
}

export function linkProps(url) {
  return /^https?:/i.test(url) ? { href: url, target: '_blank', rel: 'noopener noreferrer' } : { href: url };
}

export function Button({ href, children, className = 'btn-navy' }) {
  return <a className={`btn ${className}`} {...linkProps(href)}>{children}<Icon name="_arrow" size={18} /></a>;
}

export function Dots({ className, columns = 6, rows = 4 }) {
  return <span className={`dots ${className}`} aria-hidden="true" style={{ width: columns * 12, height: rows * 12 }} />;
}

export function Skyline({ className }) {
  return (
    <svg className={`skyline ${className}`} viewBox="0 0 640 180" aria-hidden="true">
      <path d="M0 140h25v-30h20v30h20v-45h22v45h18V55l10-55 10 55v85h25v-37h28v37h25v-20h28v20h28v-50h30v50h30v-31h30v31h20v-15h38v15h33v-25h40v25h65v-10h95v50H0z" />
    </svg>
  );
}

export function Brand({ settings, alt = '', className = '' }) {
  return (
    <span className={`brand ${className}`}>
      <img src={`/${settings.logo}`} alt={alt} width="80" height="68" />
      <span className="brand-text">
        <b>{settings.company_name}</b>
        {settings.company_suffix && <small>{settings.company_suffix}</small>}
      </span>
    </span>
  );
}
