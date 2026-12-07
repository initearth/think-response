import assert from 'node:assert/strict'
import { describe, it } from 'node:test'

import { evaluateAudit } from './check-npm-audit.mjs'

/**
 * @param {object} [options]
 * @param {string} [options.id]
 * @param {string} [options.package]
 * @param {string} [options.severity]
 * @param {string} [options.expiresAt]
 * @param {string} [options.reviewedAt]
 */
function allowlistEntry(options = {}) {
  return {
    id: options.id ?? 'GHSA-TEST-0000-0000',
    package: options.package ?? 'vite',
    severity: options.severity ?? 'high',
    reason: '仅影响开发服务器，不进入静态产物。',
    reviewedAt: options.reviewedAt ?? '2026-01-01',
    expiresAt: options.expiresAt ?? '2027-01-01',
  }
}

function advisoryReport({ id = 'GHSA-TEST-0000-0000', packageName = 'vite', severity = 'high', fixAvailable = false } = {}) {
  return {
    vulnerabilities: {
      [packageName]: {
        name: packageName,
        severity,
        isDirect: false,
        range: '<=0.0.1',
        fixAvailable,
        via: [
          {
            source: 1,
            name: packageName,
            dependency: packageName,
            title: 'test advisory',
            url: `https://github.com/advisories/${id}`,
            severity,
            range: '<=0.0.1',
          },
        ],
      },
    },
    metadata: { vulnerabilities: { total: 1, high: 1, moderate: 0, low: 0 } },
  }
}

const allowlist = { version: 1, entries: [allowlistEntry()] }

describe('npm 审计策略', () => {
  it('白名单条目命中且未过期时放行', () => {
    const result = evaluateAudit(advisoryReport(), allowlist, new Date('2026-06-01'))

    assert.equal(result.status, 'OK')
    assert.equal(result.errors.length, 0)
    assert.equal(result.allowed.length, 1)
  })

  it('白名单条目过期时失败', () => {
    const expired = { version: 1, entries: [allowlistEntry({ expiresAt: '2026-02-01' })] }
    const result = evaluateAudit(advisoryReport(), expired, new Date('2026-06-01'))

    assert.equal(result.status, 'FAILED')
    assert.ok(result.errors.some((error) => error.includes('到期')))
  })

  it('白名单条目不再命中时失败', () => {
    const stale = { version: 1, entries: [allowlistEntry({ id: 'GHSA-OTHER-1111-1111' })] }
    const result = evaluateAudit(advisoryReport(), stale, new Date('2026-06-01'))

    assert.equal(result.status, 'FAILED')
    assert.ok(result.errors.some((error) => error.includes('过期未使用')))
  })

  it('出现可用修复时要求移除白名单', () => {
    const result = evaluateAudit(advisoryReport({ fixAvailable: true }), allowlist, new Date('2026-06-01'))

    assert.equal(result.status, 'FAILED')
    assert.ok(result.errors.some((error) => error.includes('已有可用修复')))
  })

  it('严重级别与白名单不一致时失败', () => {
    const mismatched = { version: 1, entries: [allowlistEntry({ severity: 'moderate' })] }
    const result = evaluateAudit(advisoryReport(), mismatched, new Date('2026-06-01'))

    assert.equal(result.status, 'FAILED')
    assert.ok(result.errors.some((error) => error.includes('严重级别已变化')))
  })

  it('未登记的高危公告失败', () => {
    const empty = { version: 1, entries: [] }
    const result = evaluateAudit(advisoryReport(), empty, new Date('2026-06-01'))

    assert.equal(result.status, 'FAILED')
    assert.ok(result.errors.some((error) => error.includes('未登记的高危公告')))
  })

  it('未登记的低危公告仅告警', () => {
    const empty = { version: 1, entries: [] }
    const result = evaluateAudit(
      advisoryReport({ severity: 'low' }),
      empty,
      new Date('2026-06-01')
    )

    assert.equal(result.status, 'OK-with-warnings')
    assert.equal(result.errors.length, 0)
    assert.equal(result.warnings.length, 1)
  })

  it('strict-warnings 模式下未登记的中危公告失败', () => {
    const empty = { version: 1, entries: [] }
    const report = advisoryReport({ severity: 'moderate' })

    assert.equal(evaluateAudit(report, empty, new Date('2026-06-01')).status, 'OK-with-warnings')
    assert.equal(
      evaluateAudit(report, empty, new Date('2026-06-01'), { strictWarnings: true }).status,
      'FAILED'
    )
  })
})
