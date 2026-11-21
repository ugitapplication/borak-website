/**
 * index.tsx — Vite entry point for the Visual Editor React application.
 *
 * Mounts the App into the #visual-editor-root element rendered by the
 * editor.blade.php view. Assets are served by Laravel via the vite manifest.
 */

import { createRoot } from 'react-dom/client';
import { App } from './App';

const rootElement = document.getElementById('visual-editor-root');
if (!rootElement) {
  throw new Error(
    'Visual Editor: #visual-editor-root element not found in the DOM.'
  );
}

const root = createRoot(rootElement);
root.render(<App />);
