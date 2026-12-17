import { readdir, readFile, stat } from 'node:fs/promises'
import path from 'node:path'
import vm from 'node:vm'
import { fileURLToPath } from 'node:url'

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..')

async function walk(directory) {
  const entries = await readdir(directory, { withFileTypes: true })
  const children = await Promise.all(entries.map(entry => {
    const target = path.join(directory, entry.name)
    return entry.isDirectory() ? walk(target) : [target]
  }))
  return children.flat()
}

async function targetExists(fromFile, reference) {
  if (!reference || reference.startsWith('#') || /^(?:[a-z][a-z\d+.-]*:|\/\/)/i.test(reference)) return true
  const pathname = decodeURIComponent(reference.split(/[?#]/, 1)[0])
  if (!pathname) return true
  const target = path.resolve(pathname.startsWith('/') ? root : path.dirname(fromFile), `.${pathname.startsWith('/') ? pathname : `/${pathname}`}`)
  if (target !== root && !target.startsWith(root + path.sep)) return false
  try {
    const info = await stat(target)
    if (info.isDirectory()) await stat(path.join(target, 'index.html'))
    return true
  } catch {
    return false
  }
}

const files = await walk(root)
const pages = files.filter(file => file.endsWith('.html'))
const scripts = files.filter(file => file.endsWith('.js') && file !== fileURLToPath(import.meta.url))
const errors = []

for (const file of pages) {
  const html = await readFile(file, 'utf8')
  const label = path.relative(root, file)
  for (const [, reference] of html.matchAll(/\b(?:href|src)\s*=\s*["']([^"']+)["']/gi)) {
    if (!await targetExists(file, reference)) errors.push(`${label}: missing local target ${reference}`)
  }
  for (const [, source] of html.matchAll(/<script\b(?![^>]*\bsrc\s*=)[^>]*>([\s\S]*?)<\/script>/gi)) {
    try { new vm.Script(source, { filename: label }) }
    catch (error) { errors.push(`${label}: inline JavaScript: ${error.message}`) }
  }
}

for (const file of scripts) {
  try { new vm.Script(await readFile(file, 'utf8'), { filename: path.relative(root, file) }) }
  catch (error) { errors.push(`${path.relative(root, file)}: ${error.message}`) }
}

if (errors.length) {
  console.error(errors.join('\n'))
  process.exitCode = 1
} else {
  console.log(`Campus Clash check passed: ${pages.length} HTML pages, ${scripts.length} JavaScript files, and all local asset links.`)
}
