import { describe, expect, it } from 'vitest'
import { applicationServerKey, pushSupport, type PushEnvironment } from '~/utils/push'

const base: PushEnvironment = { hasServiceWorker: true, hasPushManager: true, hasNotification: true, userAgent: 'Mozilla/5.0 (X11; Linux x86_64) Chrome/140', maxTouchPoints: 0, standalone: false }

describe('push support', () => {
  it('is supported when the browser has all three APIs', () => {
    expect(pushSupport(base)).toBe('supported')
  })

  it('asks iPhone users to add the app to the home screen first', () => {
    const iphone = { ...base, hasPushManager: false, hasNotification: false, userAgent: 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) Safari/604.1' }
    expect(pushSupport(iphone)).toBe('ios-needs-install')
  })

  it('recognises an iPad that reports itself as a Mac', () => {
    const ipad = { ...base, hasPushManager: false, userAgent: 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Safari/605.1.15', maxTouchPoints: 5 }
    expect(pushSupport(ipad)).toBe('ios-needs-install')
  })

  it('says unsupported for other browsers without push, and for an installed iOS app that still lacks it', () => {
    expect(pushSupport({ ...base, hasPushManager: false })).toBe('unsupported')
    expect(pushSupport({ ...base, hasPushManager: false, userAgent: 'iPhone', standalone: true })).toBe('unsupported')
  })

  it('decodes a base64url VAPID key into bytes', () => {
    const bytes = applicationServerKey('AQID_-8')
    expect(Array.from(bytes)).toEqual([1, 2, 3, 255, 239])
  })
})
