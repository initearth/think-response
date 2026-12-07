import { spawnSync } from 'node:child_process'
import { readFileSync } from 'node:fs'
import process from 'node:process'
import { pathToFileURL } from 'node:url'

const allowlistUrl = new URL('../security/audit-allowlist.json', import.meta.url)
const severityOrder = { info: 0, low: 1, moderate: 2, high: 3, critical: 4 }

function advisoryId(url) {
  if (typeof url !== 'string') return null
  const match = url.match(/\/GHSA-[0-9a-z-]+\/?$/i)
  return match ? match[0].replace(/^\//, '').replace(/\/$/, '').toUpperCase() : null
}

function collectAdvisories(report) {
  const advisories = new Map()
  const vulnerabilities = report?.vulnerabilities ?? {}

  for (const [packageName, vulnerability] of Object.entries(vulnerabilities)) {
    const via = Array.isArray(vulnerability.via) ? vulnerability.via : []
    const severity = vulnerability.severity ?? 'info'
    let describedCount = 0

    for (const entry of via) {
      if (typeof entry === 'string') continue
      describedCount += 1

      const id = advisoryId(entry.url)
      const name = entry.name ?? packageName
      const advisorySeverity = entry.severity ?? severity
      const effectiveId = id ?? `unknown:${name}:${advisorySeverity}`
      const existing = advisories.get(effectiveId)

      if (existing) {
        if (existing.package !== name || existing.severity !== advisorySeverity) {
          existing.conflicted = true
        }
        existing.locations.add(packageName)
        continue
      }

      advisories.set(effectiveId, {
        id: effectiveId,
        package: name,
        severity: advisorySeverity,
        fixAvailable: vulnerability.fixAvailable,
        locations: new Set([packageName]),
        conflicted: false,
      })
    }

    if (describedCount === 0 && via.length === 0) {
      advisories.set(`undescribed:${packageName}:${severity}`, {
        id: `undescribed:${packageName}:${severity}`,
        package: packageName,
        severity,
        fixAvailable: vulnerability.fixAvailable,
        locations: new Set([packageName]),
        conflicted: false,
      })
    }

    for (const target of via.filter((entry) => typeof entry === 'string')) {
      if (vulnerabilities[target]) continue
      advisories.set(`missing-target:${packageName}:${target}`, {
        id: `missing-target:${packageName}:${target}`,
        package: packageName,
        severity,
        fixAvailable: vulnerability.fixAvailable,
        locations: new Set([packageName]),
        conflicted: false,
      })
    }
  }

  return advisories
}

function describeAdvisory(advisory) {
  const locations = [...advisory.locations].join(', ')
  return `${advisory.id} (${advisory.package}, ${advisory.severity}, via ${locations})`
}

export function evaluateAudit(report, allowlist, now = new Date(), { strictWarnings = false } = {}) {
  if (!report || typeof report !== 'object') {
    throw new Error('npm audit 报告格式无效')
  }
  if (report.error) {
    const detail = typeof report.error === 'string' ? report.error : JSON.stringify(report.error)
    throw new Error(`npm audit 返回错误：${detail}`)
  }
  if (!allowlist || allowlist.version !== 1 || !Array.isArray(allowlist.entries)) {
    throw new Error('安全公告白名单格式无效')
  }

  const advisories = collectAdvisories(report)
  const entryById = new Map()
  const errors = []
  const warnings = []
  const allowed = []
  const today = now.toISOString().slice(0, 10)

  for (const entry of allowlist.entries) {
    if (!entry?.id || !entry?.package || !entry?.severity || !entry?.reason) {
      errors.push('白名单条目缺少 id、package、severity 或 reason')
      continue
    }
    if (entryById.has(entry.id)) {
      errors.push(`白名单条目重复：${entry.id}`)
      continue
    }
    entryById.set(entry.id, entry)

    const advisory = advisories.get(entry.id)
    if (!advisory) {
      errors.push(`白名单条目已过期未使用：${entry.id}`)
      continue
    }

    if (advisory.conflicted) {
      errors.push(`${describeAdvisory(advisory)} 的公告信息在不同依赖间不一致`)
    }
    if (entry.package !== advisory.package) {
      errors.push(`${entry.id} 的受影响包已变化：白名单为 ${entry.package}，实测为 ${advisory.package}`)
    }
    if (entry.severity !== advisory.severity) {
      errors.push(`${entry.id} 的严重级别已变化：白名单为 ${entry.severity}，实测为 ${advisory.severity}`)
    }
    if (typeof entry.expiresAt !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(entry.expiresAt)) {
      errors.push(`${entry.id} 缺少有效的 expiresAt`)
    } else if (entry.expiresAt < today) {
      errors.push(`${entry.id} 的白名单已于 ${entry.expiresAt} 到期，需要复核`)
    }
    if (typeof entry.reviewedAt !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(entry.reviewedAt)) {
      errors.push(`${entry.id} 缺少有效的 reviewedAt`)
    } else if (entry.reviewedAt > today) {
      errors.push(`${entry.id} 的 reviewedAt ${entry.reviewedAt} 是未来日期`)
    } else if (
      typeof entry.expiresAt === 'string'
      && /^\d{4}-\d{2}-\d{2}$/.test(entry.expiresAt)
      && entry.reviewedAt > entry.expiresAt
    ) {
      errors.push(`${entry.id} 的 reviewedAt 晚于 expiresAt ${entry.expiresAt}`)
    }
    if (advisory.fixAvailable !== false) {
      errors.push(`${entry.id} 已有可用修复，请升级依赖并移除白名单条目`)
    }

    allowed.push(`${describeAdvisory(advisory)} — ${entry.reason}`)
  }

  for (const advisory of advisories.values()) {
    if (entryById.has(advisory.id)) continue
    const message = describeAdvisory(advisory)
    const severity = severityOrder[advisory.severity] ?? 0
    if (severity >= severityOrder.high || (strictWarnings && severity >= severityOrder.moderate)) {
      const label = severity >= severityOrder.high ? '高危公告' : '中危公告（strict-warnings）'
      errors.push(`发现未登记的${label}：${message}`)
    } else {
      warnings.push(`发现未登记的低危公告：${message}`)
    }
  }

  return {
    allowed,
    warnings,
    errors,
    status: errors.length > 0 ? 'FAILED' : warnings.length > 0 ? 'OK-with-warnings' : 'OK',
    summary: report.metadata?.vulnerabilities ?? {},
  }
}

function runNpmAudit() {
  const npmCli = process.env.npm_execpath
  const useNodeCli = typeof npmCli === 'string' && npmCli.endsWith('.js')
  const options = { encoding: 'utf8', maxBuffer: 16 * 1024 * 1024 }
  let result

  if (useNodeCli) {
    result = spawnSync(process.execPath, [npmCli, 'audit', '--json'], options)
  } else if (process.platform === 'win32') {
    result = spawnSync('npm audit --json', { ...options, shell: true })
  } else {
    result = spawnSync('npm', ['audit', '--json'], options)
  }

  if (result.error) throw result.error
  const output = result.stdout?.trim()
  if (!output) {
    throw new Error(result.stderr?.trim() || 'npm audit 未返回 JSON')
  }

  return JSON.parse(output)
}

function main() {
  const report = runNpmAudit()
  const allowlist = JSON.parse(readFileSync(allowlistUrl, 'utf8'))
  const strictWarnings = process.argv.includes('--strict-warnings')
  const result = evaluateAudit(report, allowlist, new Date(), { strictWarnings })
  const summary = result.summary
  const total = summary.total ?? 0

  console.log(`npm audit：${total} 个受影响包（high ${summary.high ?? 0}，moderate ${summary.moderate ?? 0}，low ${summary.low ?? 0}）`)

  for (const entry of result.allowed) console.log(`  allowed: ${entry}`)
  for (const entry of result.warnings) console.warn(`  warning: ${entry}`)
  for (const entry of result.errors) console.error(`  error: ${entry}`)

  if (result.errors.length > 0) {
    process.exitCode = 1
    return
  }

  console.log(`npm audit policy: ${result.status}（${result.allowed.length} allowed，${result.warnings.length} warnings）`)
}

if (process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href) {
  try {
    main()
  } catch (error) {
    console.error(`npm audit policy failed: ${error.message}`)
    process.exitCode = 1
  }
}
