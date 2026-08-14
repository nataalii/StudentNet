// Shared UI formatting helpers.

export function initials(name) {
  return (name || '?')
    .trim()
    .split(/\s+/)
    .map((w) => w[0])
    .slice(0, 2)
    .join('')
    .toUpperCase()
}

export function timeAgo(dateStr) {
  if (!dateStr) return ''
  const diff = (Date.now() - new Date(dateStr).getTime()) / 1000
  if (diff < 45) return 'just now'
  if (diff < 3600) return `${Math.floor(diff / 60)}m`
  if (diff < 86400) return `${Math.floor(diff / 3600)}h`
  if (diff < 604800) return `${Math.floor(diff / 86400)}d`
  return new Date(dateStr).toLocaleDateString(undefined, { month: 'short', day: 'numeric' })
}

// Deterministic gradient per user id — gives every avatar a distinct hue.
export function avatarGradient(id) {
  const hue = (Number(id) * 47) % 360
  return `linear-gradient(135deg, hsl(${hue} 78% 60%), hsl(${(hue + 40) % 360} 80% 55%))`
}
