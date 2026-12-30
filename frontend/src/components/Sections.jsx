import { useRef, useState } from 'react';
import { Button, Dots, Eyebrow, Icon, Rich, SectionHead, Skyline, linkProps, picture } from './ui.jsx';

const delay = (index) => ({ '--delay': `${index * 90}ms` });

export function Hero({ section, content }) {
  return (
    <section className="hero" id="home">
      <span className="anchor" id="hero" />
      <div className="hero-bg" {...picture(section)} />
      <svg className="hero-curve" viewBox="900 170 380 366" aria-hidden="true">
        <defs><linearGradient id="hero-gold" x1="1" y1="0" x2="0" y2="1"><stop offset="0" stopColor="#f3dc9d" /><stop offset=".22" stopColor="var(--gold-light)" /><stop offset=".55" stopColor="var(--gold)" /><stop offset="1" stopColor="var(--gold-light)" /></linearGradient></defs>
        <path d="M912 536C1080 500 1200 380 1280 180v122c-80 118-220 198-368 234z" fill="url(#hero-gold)" />
        <path d="M912 536c148-36 288-116 368-234v26c-90 112-210 176-366 208z" fill="#f6e3b0" />
        <path d="M913 536c156-32 277-96 367-209v209z" fill="color-mix(in srgb, var(--navy) 55%, #00267a)" />
        <path d="M1065 536l215-152v152z" fill="var(--navy)" />
      </svg>
      <div className="wrap hero-content">
        <Eyebrow text={section.eyebrow} />
        <h1><Rich text={section.title} /></h1>
        {section.subtitle && <p className="lead">{section.subtitle}</p>}
        {section.button_text && <Button href={section.button_link}>{section.button_text}</Button>}
        {content.heroFeatures.length > 0 && (
          <ul className="hero-features">
            {content.heroFeatures.map((item) => <li key={item.id}><span className="ring"><Icon name={item.icon} /></span>{item.title}</li>)}
          </ul>
        )}
      </div>
    </section>
  );
}

export function Highlights({ section, content }) {
  return (
    <section className="highlights" id="highlights">
      <Skyline className="right" />
      <SectionHead section={section} dash={false} />
      <div className="highlight-grid">
        {content.highlights.map((item, i) => (
          <article key={item.id} data-reveal style={delay(i)}>
            <div className="photo"><img src={`/${item.image}`} alt={item.image_alt} width="736" height="384" /></div>
            <span className="ring large"><Icon name={item.icon} /></span>
            <h3>{item.title}</h3>
            <span className="dash" />
          </article>
        ))}
      </div>
    </section>
  );
}

/** Outline of the About photo, measured from the Figma design. */
const ABOUT_FRAME = 'M957.6 242.5Q965 231.8 978 231.8L1013.8 231.8Q1026.8 231.8 1034.9 221.6L1105.1 133.7Q1114.5 122 1127.4 129.7L1271 215Q1278.7 219.6 1278.7 228.6L1278.7 541Q1278.7 553 1266.7 553L963.6 553Q950.6 553 944.2 541.7L862.9 398.9Q857 388.5 863.8 378.6z';

export function About({ section }) {
  return (
    <section className="about" id="about">
      <div className="about-text" data-reveal>
        <Eyebrow text={section.eyebrow} variant="dotted" />
        <h2><Rich text={section.title} /></h2>
        <span className="dash" />
        {section.body.split(/\n\s*\n/).map((text, i) => <p key={i}>{text}</p>)}
        {section.button_text && <Button href={section.button_link}>{section.button_text}</Button>}
      </div>
      <div className="about-art" data-reveal="right">
        <Dots className="a" columns={5} />
        <Dots className="b" columns={5} rows={2} />
        <svg viewBox="820 64 460 506" role="img" aria-label={section.image_alt || section.title.replace(/[*\n]+/g, ' ').trim()}>
          <defs>
            <clipPath id="about-clip"><path d={ABOUT_FRAME} /></clipPath>
            {/* This line runs along the gold border and uncovers it, so the border draws itself. */}
            <mask id="about-draw" maskUnits="userSpaceOnUse" x="820" y="64" width="460" height="520">
              <path className="draw" d="M1050 226H961L850 387L953 561H1070" pathLength="1" fill="none" stroke="#fff" strokeWidth="44" />
            </mask>
          </defs>
          <path d="M941 224h100v176l-65 161.6h-43.5L824.5 387z" fill="#f3f3f3" />
          <path d="M1123 68h157v230H957z" fill="var(--navy)" />
          <path d="M960 219.5h85V240h-70l-95 150 95 150h89.3v14.5l-1.3 12.1H949.8L840 386.5z" fill="var(--gold)" mask="url(#about-draw)" />
          <path className="draw line" d="M969 219L1081 68" pathLength="1" fill="none" stroke="var(--gold)" />
          <g clipPath="url(#about-clip)"><rect x="850" y="110" width="432" height="446" fill="#fff" />{section.image && <image href={`/${section.image}`} x="858" y="125.5" width="421.2" height="426" preserveAspectRatio="xMidYMid slice" />}</g>
          <path d={ABOUT_FRAME} fill="none" stroke="#fff" strokeWidth="3" />
        </svg>
      </div>
    </section>
  );
}

export function Mission({ section, content }) {
  return (
    <section className="mission" id="mission">
      <div className="mission-bg" {...picture(section)} />
      <div className="wrap">
        <div className="mission-text" data-reveal>
          <Eyebrow text={section.eyebrow} variant="gold" />
          <h2><Rich text={section.title} /></h2>
          <span className="dash" />
          {section.body && <blockquote>{section.body}</blockquote>}
        </div>
        {content.missionCards.length > 0 && (
          <div className="mission-card" data-reveal>
            {content.missionCards.map((item) => (
              <article key={item.id}>
                <span className="disc large"><Icon name={item.icon} /></span>
                <div><h3>{item.title}</h3><span className="dash" /><p>{item.description}</p></div>
              </article>
            ))}
          </div>
        )}
      </div>
    </section>
  );
}

export function Services({ section, content, onService }) {
  const popups = useRef({});
  const choose = (item) => item.button_link === '#contact' && onService(item.title);
  return (
    <section className="services" id="services">
      <svg className="corner" viewBox="0 0 260 133" aria-hidden="true"><path d="M0 0h260C150 22 60 75 0 133z" fill="var(--gold-light)" /><path d="M0 0h184C100 22 45 62 0 105z" fill="var(--navy)" /></svg>
      <Dots className="top-right" columns={5} />
      <Skyline className="left" />
      <SectionHead section={section} />
      <div className="service-grid">
        {content.services.map((item, i) => (
          <article key={item.id} data-reveal style={delay(i % 3)}>
            <div className="service-photo">
              <img src={`/${item.image}`} alt={item.image_alt} width="600" height="610" />
              <svg viewBox="0 0 380 70" preserveAspectRatio="none" aria-hidden="true"><path d="M0 61C120-13 260-13 380 61v9H0z" fill="#fff" /><path d="M0 56C120-15 260-15 380 56" fill="none" stroke="#c59a2c" strokeWidth="10" /></svg>
              <span className="disc"><Icon name={item.icon} /></span>
            </div>
            <h3>{item.title}</h3>
            <p>{item.description}</p>
            {item.button_text && (item.details
              ? <button type="button" className="more" aria-haspopup="dialog" onClick={() => popups.current[item.id].showModal()}>{item.button_text}<span className="sr-only"> about {item.title}</span> <Icon name="_arrow" size={15} /></button>
              : <a className="more" {...linkProps(item.button_link)} onClick={() => choose(item)}>{item.button_text}<span className="sr-only"> about {item.title}</span> <Icon name="_arrow" size={15} /></a>
            )}
          </article>
        ))}
      </div>
      {/* The "Learn more" text is always in the page, so search engines can read it. */}
      {content.services.filter((item) => item.details && item.button_text).map((item) => (
        <dialog key={item.id} className="popup service-popup" ref={(element) => { popups.current[item.id] = element; }} aria-labelledby={`service-${item.id}`} onClick={(event) => event.target === event.currentTarget && event.currentTarget.close()}>
          <div>
            <button type="button" className="close" aria-label="Close" onClick={() => popups.current[item.id].close()}><Icon name="_close" size={24} /></button>
            <span className="disc"><Icon name={item.icon} /></span>
            <h3 id={`service-${item.id}`}>{item.title}</h3>
            {item.details.split(/\n+/).map((text, i) => <p key={i}>{text}</p>)}
            {item.button_link && content.settings.header_button_text && <a className="btn btn-gold" {...linkProps(item.button_link)} onClick={() => { popups.current[item.id].close(); choose(item); }}>{content.settings.header_button_text}</a>}
          </div>
        </dialog>
      ))}
    </section>
  );
}

export function Process({ section, content }) {
  const steps = content.processSteps;
  return (
    <section className="process" id="process">
      <SectionHead section={section} />
      <ol className={`steps ${steps.length === 5 ? 'five' : ''}`} data-reveal="draw">
        {steps.length === 5 && (
          <svg className="wave" viewBox="0 0 1326 60" aria-hidden="true"><path pathLength="1" d="M126 30C190 14 200 6 250 6c70 0 90 30 145 27 50-3 50-9 78-5 50 8 50 26 95 22 60-3 70-30 200-38 70-6 100 20 165 21 60 0 65 22 120 22 50 0 60-32 141-25" /></svg>
        )}
        {steps.map((item, i) => (
          <li key={item.id}>
            <span className="number"><b>{String(i + 1).padStart(2, '0')}</b></span>
            <div className="photo"><img src={`/${item.image}`} alt={item.image_alt} width="390" height="436" /></div>
            <h3>{item.title}</h3>
            <span className="dash" />
            <p>{item.description}</p>
          </li>
        ))}
      </ol>
    </section>
  );
}

export function Cta({ section }) {
  return (
    <section className="cta wrap" id="cta" data-reveal>
      <div className="cta-text">
        <span className="target"><Icon name="target" size={26} /></span>
        <h2><Rich text={section.title} /></h2>
        {section.subtitle && <p>{section.subtitle}</p>}
      </div>
      <div className="photo">{section.image && <img src={`/${section.image}`} alt={section.image_alt || ''} width="736" height="384" />}</div>
      {section.button_text && <div className="cta-button"><Button href={section.button_link}>{section.button_text}</Button></div>}
    </section>
  );
}

export function Why({ section, content }) {
  const cards = content.whyCards;
  const { settings } = content;
  return (
    <section className="why" id="why">
      <div className="why-bg" {...picture(section)} />
      <Dots className="top-right" />
      <div className="wrap">
        <div className="why-text" data-reveal>
          <Eyebrow text={section.eyebrow} />
          <h2><Rich text={section.title} /></h2>
          {section.subtitle && <p className="lead">{section.subtitle}</p>}
          <span className="dash" />
        </div>
        <div className={`why-cards ${cards.length === 3 ? 'three' : ''}`} data-reveal>
          {cards.length === 3 && (
            <>
              <svg className="links" viewBox="0 0 760 520" aria-hidden="true"><path d="M237 109L286 101M475 106L524 114M381 190v28" /></svg>
              <div className="why-logo"><img src={`/${settings.logo}`} alt="" width="86" height="73" /><b>{settings.company_name}</b><small>{settings.company_suffix}</small></div>
            </>
          )}
          {cards.map((item) => <article key={item.id}><span className="disc"><Icon name={item.icon} /></span><h3>{item.title}</h3><p>{item.description}</p></article>)}
        </div>
      </div>
      <svg className="why-curve" viewBox="0 0 1440 136" preserveAspectRatio="none" aria-hidden="true"><path d="M0 0C350 70 650 95 900 95c250 0 420-30 540-83v124H0z" fill="var(--gold-light)" /><path d="M0 17c350 65 650 88 900 88 250 0 420-25 540-71v102H0z" fill="var(--navy)" /></svg>
    </section>
  );
}

function Answer({ text }) {
  return text.split('\n').map((line, i) => <p key={i}>{line.split(/(\*\*[^*]+\*\*)/).map((part, k) => (part.startsWith('**') ? <b key={k}>{part.slice(2, -2)}</b> : part))}</p>);
}

export function Faq({ section, content }) {
  const [open, setOpen] = useState(null);
  return (
    <section className="faq" id="faq">
      <div className="faq-art">
        <div className="faq-photo" {...picture(section)} />
        <svg viewBox="0 0 190 627" aria-hidden="true"><path d="M189 0C70 110 8 250 12 380c4 100 38 195 77 247H0V0z" fill="var(--gold-light)" /><path d="M129 0C60 80 6 170 0 262V0z" fill="var(--navy)" /></svg>
      </div>
      <Dots className="top-right" />
      <div className="faq-text" data-reveal>
        <span className="bubbles" aria-hidden="true"><b>?</b><i>...</i></span>
        <Eyebrow text={section.eyebrow} />
        <h2><Rich text={section.title} /></h2>
        {section.subtitle && <p className="lead">{section.subtitle}</p>}
        <span className="dash" />
      </div>
      <div className="faq-list" data-reveal>
        {content.faqs.map((item, i) => (
          <div className={`faq-item ${open === item.id ? 'open' : ''}`} key={item.id}>
            <h3>
              <button type="button" aria-expanded={open === item.id} aria-controls={`answer-${item.id}`} onClick={() => setOpen(open === item.id ? null : item.id)}>
                <span className="disc">{String(i + 1).padStart(2, '0')}</span><span>{item.question}</span><Icon name="_chevron" size={13} />
              </button>
            </h3>
            <div className="answer" id={`answer-${item.id}`} inert={open !== item.id}><div><Answer text={item.answer} /></div></div>
          </div>
        ))}
      </div>
    </section>
  );
}
