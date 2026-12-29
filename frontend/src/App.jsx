import { useCallback, useEffect, useState } from 'react';
import Header from './components/Header.jsx';
import Footer from './components/Footer.jsx';
import FloatingIcons from './components/FloatingIcons.jsx';
import Contact from './components/Contact.jsx';
import { About, Cta, Faq, Hero, Highlights, Mission, Process, Services, Why } from './components/Sections.jsx';

const SECTIONS = { hero: Hero, highlights: Highlights, about: About, mission: Mission, services: Services, process: Process, cta: Cta, why: Why, faq: Faq, contact: Contact };

// Text that appears line by line when its section scrolls into view. Headings appear word by word (see Rich).
const TEXT = '.eyebrow, h3, p:not(.eyebrow), blockquote, .contact-details li, .footer-grid h2, .footer-grid li';

// In the finished build PHP writes the content into the page, so nothing has to load first.
function embeddedContent() {
  const element = document.getElementById('site-content');
  return element ? JSON.parse(element.textContent) : null;
}

function applySettings(settings) {
  const root = document.documentElement.style;
  root.setProperty('--navy', settings.color_navy);
  root.setProperty('--gold', settings.color_gold);
  root.setProperty('--gold-light', settings.color_gold_light);
  document.title = settings.meta_title;
  const meta = { 'name="description"': settings.meta_description, 'name="keywords"': settings.meta_keywords, 'property="og:title"': settings.meta_title, 'property="og:description"': settings.meta_description };
  Object.entries(meta).forEach(([selector, value]) => document.querySelector(`meta[${selector}]`)?.setAttribute('content', value || ''));
  document.querySelector('link[rel=icon]').href = `/${settings.favicon}`;
}

export default function App() {
  const [content, setContent] = useState(embeddedContent);
  const [failed, setFailed] = useState(false);
  const [service, setService] = useState('');

  const load = useCallback(async () => {
    setFailed(false);
    try {
      const response = await fetch('/api/content.php');
      if (!response.ok) throw new Error(`HTTP ${response.status}`);
      setContent(await response.json());
    } catch {
      setFailed(true);
    }
  }, []);

  useEffect(() => { if (!content) load(); }, [content, load]);

  useEffect(() => {
    if (!content) return undefined;
    applySettings(content.settings);
    if (window.location.hash.length > 1) document.getElementById(window.location.hash.slice(1))?.scrollIntoView();

    const items = document.querySelectorAll('[data-reveal]');
    items.forEach((item) => [...item.querySelectorAll(TEXT)].filter((text) => !text.closest('.answer')).forEach((text, i) => {
      text.classList.add('text-in');
      text.style.setProperty('--text', Math.min(i, 9));
    }));
    const observer = new IntersectionObserver((entries) => entries.forEach((entry) => {
      if (entry.isIntersecting) { entry.target.classList.add('seen'); observer.unobserve(entry.target); }
    }), { rootMargin: '0px 0px -8% 0px' });
    items.forEach((item) => observer.observe(item));
    return () => observer.disconnect();
  }, [content]);

  if (!content) {
    return (
      <main className="loading" aria-busy={!failed}>
        {failed
          ? <div role="alert"><p>The website could not be loaded.</p><button type="button" className="btn btn-navy" onClick={load}>Try again</button></div>
          : <span className="spinner" role="status"><span className="sr-only">Loading</span></span>}
      </main>
    );
  }

  return (
    <>
      <a className="skip" href="#main">Skip to content</a>
      <Header content={content} />
      <main id="main" tabIndex={-1}>
        {content.sections.map((section) => {
          const Section = SECTIONS[section.section_key];
          return Section ? <Section key={section.id} section={section} content={content} service={service} onService={setService} /> : null;
        })}
      </main>
      <Footer content={content} onService={setService} />
      <FloatingIcons items={content.floating} />
    </>
  );
}
