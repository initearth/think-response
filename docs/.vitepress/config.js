// ══════════════════════════════════════════════════════════
// 仓库 / 包信息
// ══════════════════════════════════════════════════════════
const OWNER = 'initearth'
const REPO = 'think-response'
const PKG_TITLE = 'think-response'
const PKG_DESC = '为 ThinkPHP 8 API 项目提供规范统一的响应数据结构'

// 项目页默认 base 为 /<repo>/；自定义域名或本地根路径可设置 VITEPRESS_BASE=/。
const rawBase = process.env.VITEPRESS_BASE || `/${REPO}/`
const base = rawBase.endsWith('/') ? rawBase : `${rawBase}/`
const rawSiteUrl = process.env.VITEPRESS_SITE_URL || `https://${OWNER}.github.io/${REPO}/`
const siteUrl = rawSiteUrl.endsWith('/') ? rawSiteUrl : `${rawSiteUrl}/`
const repoUrl = `https://github.com/${OWNER}/${REPO}`

export default {
  base,
  lang: 'zh-CN',
  title: PKG_TITLE,
  description: PKG_DESC,
  cleanUrls: true,
  lastUpdated: false,
  ignoreDeadLinks: false,
  srcExclude: ['README.md'],

  head: [
    ['link', { rel: 'icon', type: 'image/svg+xml', href: `${base}favicon.svg` }],
    ['meta', { name: 'theme-color', content: '#ffffff' }],
    ['meta', { property: 'og:type', content: 'website' }],
    ['meta', { name: 'twitter:card', content: 'summary' }],
  ],

  transformHead({ page, title, description }) {
    const normalized = String(page ?? '')
      .replace(/\\/g, '/')
      .replace(/\.md$/, '')
      .replace(/\/index$/, '/')
    const path = normalized === 'index' ? '' : normalized.replace(/^\//, '')
    const pageUrl = `${siteUrl}${path}`
    return [
      ['link', { rel: 'canonical', href: pageUrl }],
      ['meta', { property: 'og:url', content: pageUrl }],
      ['meta', { property: 'og:title', content: title }],
      ['meta', { property: 'og:description', content: description }],
    ]
  },

  themeConfig: {
    nav: [
      { text: '指南', link: '/guide/' },
      { text: 'API', link: '/api/' },
      { text: 'FAQ', link: '/guide/faq' },
      { text: 'GitHub', link: repoUrl },
    ],

    outline: [2, 3],

    search: {
      provider: 'local',
    },

    socialLinks: [
      { icon: 'github', link: repoUrl },
    ],

    sidebar: [
      {
        text: '开始使用',
        collapsed: false,
        items: [
          { text: '简介', link: '/guide/' },
          { text: '环境要求', link: '/guide/requirements' },
          { text: '安装', link: '/guide/installation' },
          { text: '快速开始', link: '/guide/quickstart' },
        ],
      },
      {
        text: '核心能力',
        collapsed: false,
        items: [
          { text: '响应结构', link: '/guide/response' },
          { text: '业务码', link: '/guide/codes' },
          { text: '数据格式化', link: '/guide/formatting' },
          { text: '异常处理', link: '/guide/exception' },
          { text: '配置参考', link: '/guide/configuration' },
        ],
      },
      {
        text: 'API',
        collapsed: false,
        items: [
          { text: '总览', link: '/api/' },
          { text: 'Response', link: '/api/response' },
          { text: 'Service', link: '/api/service' },
          { text: '契约与类型', link: '/api/types' },
          { text: '异常', link: '/api/exception' },
        ],
      },
      {
        text: '帮助与资源',
        collapsed: false,
        items: [
          { text: '常见问题', link: '/guide/faq' },
          { text: '代码示例', link: `${repoUrl}/tree/main/examples` },
        ],
      },
      {
        text: '项目信息',
        collapsed: false,
        items: [
          { text: '版本说明', link: '/changelog' },
          { text: '关于我们', link: '/about' },
        ],
      },
    ],

    footer: {
      message: '基于 ThinkPHP 8.1 的响应结构扩展包',
      copyright: 'Copyright © initearth',
    },
  },
}
