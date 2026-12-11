import { describe, expect, it } from 'vitest'
import { errorFor, OFFLINE_MESSAGE } from '~/utils/api-error'

describe('API errors for people', () => {
  it('explains a network failure as offline', () => {
    const e = errorFor(0, null)
    expect(e.offline).toBe(true)
    expect(e.message).toBe(OFFLINE_MESSAGE)
  })

  it('passes the API sentence for client errors', () => {
    expect(errorFor(409, { code: 'lumi_client_points', message: 'Masz 299 pkt, ta nagroda kosztuje 300 pkt.' }).message).toBe('Masz 299 pkt, ta nagroda kosztuje 300 pkt.')
  })

  it('never shows server internals', () => {
    const e = errorFor(500, { message: 'PDOException: SQLSTATE[42S02] in /var/www/html/wp-content/…' })
    expect(e.message).not.toContain('SQL')
    expect(e.status).toBe(500)
  })

  it('asks to sign in again after a 401 and survives a body that is not JSON', () => {
    expect(errorFor(401, 'oops').message).toBe('Zaloguj się ponownie.')
    expect(errorFor(422, null).message).toBe('Nie udało się. Spróbuj jeszcze raz.')
  })

  it('keeps per-field messages of a rejected form', () => {
    const error = errorFor(422, { code: 'lumi_invalid', message: 'Popraw zaznaczone pola.', data: { status: 422, errors: { phone: 'Wpisz 9 cyfr.', bad: 5 } } })

    expect(error.fields).toEqual({ phone: 'Wpisz 9 cyfr.' })
  })
})
