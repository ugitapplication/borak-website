/**
 * App.tsx — Visual Editor root component.
 *
 * Wraps EditorShell with document data injected from the Blade view via
 * window.VISUAL_EDITOR. Handles global keyboard shortcuts (undo/redo)
 * without intercepting input fields.
 */

import { useEffect, useState } from 'react';
import { EditorShell } from './components/EditorShell';

interface WindowWithVisualEditor extends Window {
  VISUAL_EDITOR?: {
    page: {
      id: number;
      title: string;
      slug: string;
      content_type: string;
      content_version: number;
      template: string | null;
    };
    routes: {
      document: string;
      manifest: string;
      save: string;
      'preview-snapshot': string;
      submit: string;
      approve: string;
      'request-changes': string;
      publish: string;
      'review-status': string;
      media: string;
      'preview-embed': string;
      revisions?: string;
      restore?: string;
      'preview-link'?: string;
      entities?: string;
    };
  };
}

declare const window: WindowWithVisualEditor;

const INPUT_SELECTORS =
  'input, textarea, select, [contenteditable="true"], [role="textbox"]';

export function App() {
  const [config, setConfig] = useState<{
    documentUrl: string;
    manifestUrl: string;
    pageTitle: string;
    saveUrl: string;
    previewSnapshotUrl: string;
    previewEmbedUrl: string;
    submitUrl: string;
    approveUrl: string;
    requestChangesUrl: string;
    publishUrl: string;
    reviewStatusUrl: string;
    mediaUrl: string;
    revisionsUrl?: string;
    restoreUrl?: string;
    entitiesUrl?: string;
    previewLinkUrl?: string;
  } | null>(null);

  useEffect(() => {
    const ve = window.VISUAL_EDITOR;
    if (!ve?.routes?.document || !ve?.routes?.manifest) {
      setConfig(null);
      return;
    }
    setConfig({
      documentUrl: ve.routes.document,
      manifestUrl: ve.routes.manifest,
      pageTitle: ve.page?.title ?? 'Visual Editor',
      saveUrl: ve.routes.save,
      previewSnapshotUrl: ve.routes['preview-snapshot'],
      previewEmbedUrl: ve.routes['preview-embed'],
      submitUrl: ve.routes.submit,
      approveUrl: ve.routes.approve,
      requestChangesUrl: ve.routes['request-changes'],
      publishUrl: ve.routes.publish,
      reviewStatusUrl: ve.routes['review-status'],
      mediaUrl: ve.routes.media,
      // The blade view emits an empty string when a route is not (yet)
      // registered; treat that as absent so dependent UI stays hidden.
      revisionsUrl: ve.routes.revisions || undefined,
      restoreUrl: ve.routes.restore || undefined,
      entitiesUrl: ve.routes.entities || undefined,
      previewLinkUrl: ve.routes['preview-link'] || undefined,
    });
  }, []);

  // Global keyboard shortcuts for undo/redo.
  // Do not fire when the user is typing in an input, textarea or select.
  useEffect(() => {
    const handleKeyDown = (event: KeyboardEvent) => {
      const target = event.target as HTMLElement | null;
      if (target && target.closest(INPUT_SELECTORS)) {
        return;
      }

      if (event.key === 'z' && (event.ctrlKey || event.metaKey)) {
        if (event.shiftKey) {
          // Redo: Ctrl+Shift+Z / Cmd+Shift+Z
          event.preventDefault();
          window.dispatchEvent(new CustomEvent('ve:redo'));
        } else {
          // Undo: Ctrl+Z / Cmd+Z
          event.preventDefault();
          window.dispatchEvent(new CustomEvent('ve:undo'));
        }
      }

      if (event.key === 'y' && event.ctrlKey && !event.metaKey) {
        // Redo: Ctrl+Y (Windows/Linux)
        event.preventDefault();
        window.dispatchEvent(new CustomEvent('ve:redo'));
      }
    };

    window.addEventListener('keydown', handleKeyDown);
    return () => window.removeEventListener('keydown', handleKeyDown);
  }, []);

  if (!config) {
    return (
      <div className="flex h-screen items-center justify-center bg-gray-100 text-gray-600 text-sm">
        Initializing Visual Editor…
      </div>
    );
  }

  return (
    <EditorShell
      documentUrl={config.documentUrl}
      manifestUrl={config.manifestUrl}
      pageTitle={config.pageTitle}
      saveUrl={config.saveUrl}
      previewSnapshotUrl={config.previewSnapshotUrl}
      previewEmbedUrl={config.previewEmbedUrl}
      submitUrl={config.submitUrl}
      approveUrl={config.approveUrl}
      requestChangesUrl={config.requestChangesUrl}
      publishUrl={config.publishUrl}
      reviewStatusUrl={config.reviewStatusUrl}
      mediaUrl={config.mediaUrl}
      revisionsUrl={config.revisionsUrl}
      restoreUrl={config.restoreUrl}
      entitiesUrl={config.entitiesUrl}
    />
  );
}
