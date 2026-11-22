/**
 * API helpers for the Visual Editor.
 *
 * Uses same-origin Laravel session authentication with CSRF protection.
 * All endpoints are authenticated; no draft content is exposed publicly.
 */

import type {
  BlockManifest,
  PageDocument,
  ReviewStatus,
} from '@/types/document';

const CSRF_HEADER = 'X-XSRF-TOKEN';

function getCsrfToken(): string | null {
  if (typeof document === 'undefined') {
    return null;
  }

  const meta = document.head.querySelector('meta[name="csrf-token"]');
  if (meta) {
    return meta.getAttribute('content');
  }

  // Laravel also sets the XSRF-TOKEN cookie.
  const match = document.cookie.match(
    new RegExp('(^| )' + 'XSRF-TOKEN' + '=([^;]+)')
  );
  return match ? decodeURIComponent(match[2]) : null;
}

export function apiHeaders(): HeadersInit {
  const headers: HeadersInit = {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  };

  const token = getCsrfToken();
  if (token) {
    (headers as Record<string, string>)[CSRF_HEADER] = token;
  }

  return headers;
}

export async function fetchDocument(url: string): Promise<PageDocument> {
  const response = await fetch(url, {
    method: 'GET',
    headers: apiHeaders(),
    credentials: 'same-origin',
  });

  if (!response.ok) {
    throw new Error(`Failed to load document: ${response.status} ${response.statusText}`);
  }

  return (await response.json()) as PageDocument;
}

export async function fetchManifest(url: string): Promise<BlockManifest> {
  const response = await fetch(url, {
    method: 'GET',
    headers: apiHeaders(),
    credentials: 'same-origin',
  });

  if (!response.ok) {
    throw new Error(`Failed to load manifest: ${response.status} ${response.statusText}`);
  }

  return (await response.json()) as BlockManifest;
}

export interface SaveDraftRequest {
  blocks: PageDocument['blocks'];
  etag?: string | null;
}

interface SaveDraftResponse {
  revision_id: number;
  branch_id: string | null;
  content_version: number;
  etag: string;
}

/**
 * Save the full document draft. Returns the revision id, branch id,
 * content version and etag (fingerprint) from the server.
 */
export async function saveDraft(
  url: string,
  body: SaveDraftRequest,
): Promise<SaveDraftResponse> {
  const response = await fetch(url, {
    method: 'POST',
    headers: apiHeaders(),
    credentials: 'same-origin',
    body: JSON.stringify(body),
  });

  if (response.status === 409) {
    const bodyText = await response.text();
    const error = new Error('CONFLICT') as Error & { status: number; data?: unknown };
    error.status = 409;
    try {
      error.data = bodyText ? JSON.parse(bodyText) : null;
    } catch {
      error.data = bodyText;
    }
    throw error;
  }

  if (!response.ok) {
    throw new Error(`Failed to save draft: ${response.status} ${response.statusText}`);
  }

  return (await response.json()) as SaveDraftResponse;
}

interface PreviewSnapshotRequest {
  page: PageDocument['page'];
  blocks: PageDocument['blocks'];
}

interface PreviewSnapshotResponse {
  nonce: string;
  preview_url: string;
}

/**
 * Store a nonce-bound preview snapshot and return the preview URL.
 */
export async function createPreviewSnapshot(
  url: string,
  body: PreviewSnapshotRequest,
): Promise<PreviewSnapshotResponse> {
  const response = await fetch(url, {
    method: 'POST',
    headers: apiHeaders(),
    credentials: 'same-origin',
    body: JSON.stringify(body),
  });

  if (!response.ok) {
    throw new Error(`Failed to create preview snapshot: ${response.status} ${response.statusText}`);
  }

  return (await response.json()) as PreviewSnapshotResponse;
}

interface SubmitReviewRequest {
  summary?: string | null;
}

interface SubmitReviewResponse {
  revision_id: number;
  revision_number: number;
  review_id: number;
  decision: string;
}

/**
 * Submit the active branch head for review.
 */
export async function submitForReview(
  url: string,
  body?: SubmitReviewRequest,
): Promise<SubmitReviewResponse> {
  const response = await fetch(url, {
    method: 'POST',
    headers: apiHeaders(),
    credentials: 'same-origin',
    body: JSON.stringify(body ?? {}),
  });

  if (!response.ok) {
    throw new Error(`Failed to submit for review: ${response.status} ${response.statusText}`);
  }

  return (await response.json()) as SubmitReviewResponse;
}

interface ApproveReviewRequest {
  comments?: string | null;
}

interface ApproveReviewResponse {
  review_id: number;
  decision: string;
  revision_id: number;
}

/**
 * Approve the pending review submission (maker-checker enforced).
 */
export async function approveReview(
  url: string,
  body?: ApproveReviewRequest,
): Promise<ApproveReviewResponse> {
  const response = await fetch(url, {
    method: 'POST',
    headers: apiHeaders(),
    credentials: 'same-origin',
    body: JSON.stringify(body ?? {}),
  });

  if (!response.ok) {
    throw new Error(`Failed to approve review: ${response.status} ${response.statusText}`);
  }

  return (await response.json()) as ApproveReviewResponse;
}

interface RequestChangesRequest {
  comments: string;
}

interface RequestChangesResponse {
  review_id: number;
  decision: string;
  revision_id: number;
}

/**
 * Request changes on the pending review submission.
 */
export async function requestChanges(
  url: string,
  body: RequestChangesRequest,
): Promise<RequestChangesResponse> {
  const response = await fetch(url, {
    method: 'POST',
    headers: apiHeaders(),
    credentials: 'same-origin',
    body: JSON.stringify(body),
  });

  if (!response.ok) {
    throw new Error(`Failed to request changes: ${response.status} ${response.statusText}`);
  }

  return (await response.json()) as RequestChangesResponse;
}

interface PublishResponse {
  status: string;
  published_at: string | null;
  event_id: number | null;
}

/**
 * Publish the exact approved revision.
 */
export async function publishPage(url: string): Promise<PublishResponse> {
  const response = await fetch(url, {
    method: 'POST',
    headers: apiHeaders(),
    credentials: 'same-origin',
    body: JSON.stringify({}),
  });

  if (!response.ok) {
    throw new Error(`Failed to publish: ${response.status} ${response.statusText}`);
  }

  return (await response.json()) as PublishResponse;
}

/**
 * Fetch the current review status summary for the page.
 */
export async function fetchReviewStatus(url: string): Promise<ReviewStatus> {
  const response = await fetch(url, {
    method: 'GET',
    headers: apiHeaders(),
    credentials: 'same-origin',
  });

  if (!response.ok) {
    throw new Error(`Failed to load review status: ${response.status} ${response.statusText}`);
  }

  return (await response.json()) as ReviewStatus;
}

export interface MediaItem {
  id: number;
  uuid: string;
  title: string | null;
  original_name: string | null;
  mime_type: string | null;
  size: number;
  width: number | null;
  height: number | null;
  alt_text: string | null;
  url: string | null;
  created_at: string | null;
}

export interface RevisionListItem {
  id: number;
  revision_number: number;
  note: string | null;
  created_at: string;
  author_name: string | null;
}

interface RevisionListResponse {
  revisions: RevisionListItem[];
}

/**
 * Fetch the revision history for the page, newest first.
 */
export async function fetchRevisions(url: string): Promise<RevisionListItem[]> {
  const response = await fetch(url, {
    method: 'GET',
    headers: apiHeaders(),
    credentials: 'same-origin',
  });

  if (!response.ok) {
    throw new Error(`Failed to load revisions: ${response.status} ${response.statusText}`);
  }

  const data = (await response.json()) as RevisionListResponse;
  return data.revisions ?? [];
}

interface RestoreRevisionResponse {
  revision_id: number;
  content_version: number;
  etag: string;
}

/**
 * Restore a prior revision as the current draft. Returns the new revision
 * id, content version and etag from the server.
 */
export async function restoreRevision(
  url: string,
  revisionId: number,
): Promise<RestoreRevisionResponse> {
  const response = await fetch(url, {
    method: 'POST',
    headers: apiHeaders(),
    credentials: 'same-origin',
    body: JSON.stringify({ revision_id: revisionId }),
  });

  if (!response.ok) {
    throw new Error(`Failed to restore revision: ${response.status} ${response.statusText}`);
  }

  return (await response.json()) as RestoreRevisionResponse;
}

export interface EntitySearchResult {
  id: number;
  label: string;
  subtitle: string | null;
}

interface EntitySearchResponse {
  data: EntitySearchResult[];
}

/**
 * Search linkable records (projects or people) for the entity picker.
 */
export async function fetchEntities(
  url: string,
  type: 'project' | 'person',
  query?: string,
): Promise<EntitySearchResult[]> {
  const params = new URLSearchParams({ type });
  if (query) {
    params.set('q', query);
  }

  const response = await fetch(`${url}?${params.toString()}`, {
    method: 'GET',
    headers: apiHeaders(),
    credentials: 'same-origin',
  });

  if (!response.ok) {
    throw new Error(`Failed to search: ${response.status} ${response.statusText}`);
  }

  const data = (await response.json()) as EntitySearchResponse;
  return data.data ?? [];
}

interface MediaResponse {
  media: MediaItem[];
}

/**
 * Fetch authorized public image media for the media picker.
 */
export async function fetchMedia(url: string, search?: string): Promise<MediaItem[]> {
  const qs = search ? '?search=' + encodeURIComponent(search) : '';
  const response = await fetch(url + qs, {
    method: 'GET',
    headers: apiHeaders(),
    credentials: 'same-origin',
  });

  if (!response.ok) {
    throw new Error(`Failed to load media: ${response.status} ${response.statusText}`);
  }

  const data = (await response.json()) as MediaResponse;
  return data.media;
}
