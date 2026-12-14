/**
 * When using `output: 'export'`, Next.js requires `generateStaticParams()` to
 * return at least one path whenever `revalidate !== 0`. During CI / offline
 * builds the LMS API may return zero tags, courses, etc. — which would
 * otherwise fail the build. We emit this sentinel once and treat it as 404
 * in the page.
 */
export const BUILD_PLACEHOLDER_PARAM = '__build_placeholder__';
