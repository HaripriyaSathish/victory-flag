import { createRoot } from 'react-dom/client';
import '@fontsource/gelasio/latin-700.css';
import '@fontsource/gelasio/latin-400-italic.css';
import '@fontsource/pt-sans/latin-400.css';
import '@fontsource/pt-sans/latin-700.css';
import './styles.css';
import App from './App.jsx';

// The design is a 1440px frame. On desktops it is scaled to the window, so every gap keeps its exact proportion.
const desktop = window.matchMedia('(min-width:1340px)');
function fitDesign() {
  const root = document.documentElement;
  root.style.zoom = desktop.matches ? root.clientWidth / 1440 : '';
}
fitDesign();
window.addEventListener('resize', fitDesign);

createRoot(document.getElementById('root')).render(<App />);
