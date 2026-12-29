import { useEffect, useRef, useState } from 'react';
import { Dots, Eyebrow, Icon, Rich, linkProps } from './ui.jsx';

const EMPTY = { name: '', email: '', phone: '', service: '', message: '' };
const FIELDS = Object.keys(EMPTY);

/** Same rules as backend/src/validation.php. */
function check(field, values, { min, max }) {
  const value = values[field].trim();
  switch (field) {
    case 'name':
      if (!value) return 'Please enter your name.';
      if (value.length < 2 || value.length > 80) return 'Name must be 2 to 80 characters.';
      return /^[\p{L}\p{M}][\p{L}\p{M} .'’-]*$/u.test(value) ? '' : 'Name can contain letters only.';
    case 'email':
      if (!value) return 'Please enter your email address.';
      return value.length <= 160 && /^[^\s@]+@[^\s@.]+(\.[^\s@.]+)+$/.test(value) ? '' : 'Please enter a valid email address, like name@example.com.';
    case 'phone':
      if (!value) return 'Please enter your phone number.';
      if (!/^[0-9]+$/.test(value)) return 'Phone number can contain digits only.';
      if (value.length < min || value.length > max) return min === max ? `Phone number must be exactly ${min} digits.` : `Phone number must be ${min} to ${max} digits.`;
      return /^(\d)\1+$/.test(value) ? 'Please enter a real phone number.' : '';
    case 'service':
      return value ? '' : 'Please select a service.';
    default:
      if (!value) return 'Please enter your message.';
      return value.length < 10 || value.length > 1000 ? 'Message must be 10 to 1000 characters.' : '';
  }
}

export default function Contact({ section, content, service, onService }) {
  const { settings, services } = content;
  const limits = { min: Number(settings.phone_min_digits) || 7, max: Number(settings.phone_max_digits) || 15 };
  const [values, setValues] = useState(EMPTY);
  const [errors, setErrors] = useState({});
  const [sending, setSending] = useState(false);
  const [notice, setNotice] = useState('');
  const [popup, setPopup] = useState('');
  const form = useRef(null);
  const dialog = useRef(null);

  // "Learn More" on a service card selects that service here.
  useEffect(() => {
    if (!service) return;
    setValues((old) => ({ ...old, service }));
    setErrors((old) => ({ ...old, service: '' }));
    onService('');
  }, [service, onService]);

  useEffect(() => { if (popup) dialog.current.showModal(); }, [popup]);

  const change = (event) => {
    const { name } = event.target;
    let { value } = event.target;
    let message = errors[name] ? undefined : '';
    if (name === 'phone') {
      const digits = value.replace(/\D/g, '').slice(0, limits.max);
      if (/[^\d\s+()-]/.test(value)) message = 'Phone number can contain digits only.';
      value = digits;
    }
    const next = { ...values, [name]: value };
    setValues(next);
    setErrors({ ...errors, [name]: message ?? check(name, next, limits) });
  };
  const blur = (event) => {
    const { name } = event.target;
    if (values[name]) setErrors({ ...errors, [name]: check(name, values, limits) });
  };
  const showErrors = (found) => {
    setErrors(found);
    const first = FIELDS.find((field) => found[field]);
    if (first) form.current.elements[first].focus();
  };

  const submit = async (event) => {
    event.preventDefault();
    setNotice('');
    const found = Object.fromEntries(FIELDS.map((field) => [field, check(field, values, limits)]));
    if (Object.values(found).some(Boolean)) { showErrors(found); return; }
    setSending(true);
    try {
      const response = await fetch('/api/contact.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ...values, website: form.current.elements.website.value }) });
      const data = await response.json();
      if (response.ok) {
        setValues(EMPTY);
        setErrors({});
        setPopup(data.message);
      } else {
        if (data.errors) showErrors(data.errors);
        setNotice(data.error);
      }
    } catch {
      setNotice('Your message was not sent. Please check your connection and try again.');
    } finally {
      setSending(false);
    }
  };

  const props = (name) => ({ id: `contact-${name}`, name, value: values[name], onChange: change, onBlur: blur, required: true, 'aria-invalid': !!errors[name], 'aria-describedby': errors[name] ? `error-${name}` : undefined });
  const field = (name, icon, control) => (
    <div className={`input ${errors[name] ? 'invalid' : ''}`}>
      <div className="control"><Icon name={icon} size={20} />{control}</div>
      {errors[name] && <p className="field-error" id={`error-${name}`}>{errors[name]}</p>}
    </div>
  );
  const label = (key) => ({ placeholder: `${settings[key]} *`, 'aria-label': `${settings[key]} *` });

  const details = [
    ['phone', settings.label_phone, settings.phone, `tel:${settings.phone.replace(/[^+\d]/g, '')}`],
    ['email', settings.label_email, settings.email, `mailto:${settings.email}`],
    ['location', settings.label_address, settings.address, settings.map_link],
  ];

  return (
    <section className="contact" id="contact">
      <div className="contact-bg" style={section.image ? { backgroundImage: `url("/${section.image}")` } : undefined} />
      <Dots className="top-left" />
      <div className="contact-text" data-reveal>
        <Eyebrow text={section.eyebrow} />
        <h2><Rich text={section.title} /></h2>
        {section.subtitle && <p className="lead">{section.subtitle}</p>}
        <ul className="contact-details">
          {details.map(([icon, name, value, url]) => (
            <li key={icon}><span className="disc"><Icon name={icon} size={20} /></span><div><span>{name}</span>{url ? <a {...linkProps(url)}>{value}</a> : <b>{value}</b>}</div></li>
          ))}
        </ul>
      </div>
      <form className="contact-form" ref={form} onSubmit={submit} noValidate data-reveal>
        <h3><Icon name="send" size={20} />{settings.form_title}</h3>
        {field('name', 'person', <input type="text" autoComplete="name" maxLength={80} {...label('form_name')} {...props('name')} />)}
        {field('email', 'email', <input type="email" autoComplete="email" maxLength={160} {...label('form_email')} {...props('email')} />)}
        {field('phone', 'phone', <input type="tel" inputMode="numeric" autoComplete="tel" {...label('form_phone')} {...props('phone')} />)}
        {field('service', 'building', (
          <>
            <select aria-label={`${settings.form_service} *`} {...props('service')}>
              <option value="">{settings.form_service} *</option>
              {services.map((item) => <option key={item.id}>{item.title}</option>)}
            </select>
            <Icon name="_down" size={22} />
          </>
        ))}
        {field('message', 'message', <textarea rows={4} maxLength={1000} {...label('form_message')} {...props('message')} />)}
        <div className="trap" aria-hidden="true"><input type="text" name="website" tabIndex={-1} autoComplete="off" /></div>
        {notice && <p className="form-notice" role="alert">{notice}</p>}
        <button className="btn btn-gold" disabled={sending}>{sending ? 'Sending...' : settings.form_button}<Icon name="_arrow" size={16} /></button>
      </form>
      <dialog className="popup" ref={dialog} onClose={() => setPopup('')} aria-labelledby="popup-message">
        <Icon name="_check" size={62} />
        <p id="popup-message">{popup}</p>
        <button type="button" className="btn btn-gold" onClick={() => dialog.current.close()}>OK</button>
      </dialog>
    </section>
  );
}
