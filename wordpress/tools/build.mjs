/**
 * Gera em wordpress/dist os zips para instalar no Plesk:
 *
 *   pnpm exec tsx wordpress/tools/build.mjs
 *
 * Os textos e as fotografias vêm de src/seed, que continua a ser a única fonte.
 */
import fs from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'
import zlib from 'node:zlib'
import sharp from 'sharp'
import * as C from '../../src/seed/content'
import * as E from '../../src/seed/content.en'
import * as Q from '../../src/seed/content.equipment'
import { laserWeldingGalleryPt as a } from '../../src/seed/content.laser-welding'
import { laserWeldingGalleryEn as a2 } from '../../src/seed/content.laser-welding.en'
import { ironMetalworkGalleryPt as b } from '../../src/seed/content.iron-metalwork'
import { ironMetalworkGalleryEn as b2 } from '../../src/seed/content.iron-metalwork.en'
import { stainlessSteelGalleryPt as c } from '../../src/seed/content.stainless-steel'
import { stainlessSteelGalleryEn as c2 } from '../../src/seed/content.stainless-steel.en'
import { aluminiumGalleryPt as d } from '../../src/seed/content.aluminium'
import { aluminiumGalleryEn as d2 } from '../../src/seed/content.aluminium.en'
import { cortenGalleryPt as e } from '../../src/seed/content.corten'
import { cortenGalleryEn as e2 } from '../../src/seed/content.corten.en'
import { indoorGalleryPt as f } from '../../src/seed/content.indoor'
import { indoorGalleryEn as f2 } from '../../src/seed/content.indoor.en'
import { outdoorGalleryPt as g } from '../../src/seed/content.outdoor'
import { outdoorGalleryEn as g2 } from '../../src/seed/content.outdoor.en'

const here = path.dirname(fileURLToPath(import.meta.url))
const root = path.resolve(here, '../..')
const assets = path.join(root, 'src/seed/assets')
const dist = path.join(root, 'wordpress/dist')
const big = {
  'laser-welding': [a, a2],
  'iron-metalwork': [b, b2],
  'stainless-steel-metalwork': [c, c2],
  'aluminium-metalwork': [d, d2],
  'corten-steel-metalwork': [e, e2],
  'indoor-surface-treatment': [f, f2],
  'outdoor-surface-treatment': [g, g2],
}
const media = {}
const M = (file, pt, en) => {
  media[file] ??= { alt_pt: pt, alt_en: en || pt }
  return file
}
const esc = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
const runs = (p) =>
  (p ?? [])
    .map(
      (r) =>
        '<p>' +
        r
          .map((x) => (typeof x === 'string' ? esc(x) : `<strong>${esc(x.text)}</strong>`))
          .join('') +
        '</p>',
    )
    .join('\n')
const services = C.services.map((s) => {
  const en = E.servicesEn[s.slug] ?? {}
  const G = big[s.slug]
  const pt = G ? G[0].map((p) => ({ ...p, alt: p.description })) : (s.gallery ?? [])
  const eg = G ? G[1].map((p) => ({ ...p, alt: p.description })) : (en.gallery ?? [])
  return {
    slug: s.slug,
    title_pt: s.title,
    title2_pt: s.titleSecondLine ?? '',
    title_en: en.title ?? '',
    title2_en: en.titleSecondLine ?? '',
    intro_pt: s.intro ?? '',
    intro_en: en.intro ?? '',
    image: M(s.file, s.alt, en.alt),
    gallery: pt.map((p, i) => ({
      image: M(p.file, p.alt || s.alt, eg[i]?.alt || en.alt),
      client_pt: p.client ?? '',
      client_en: eg[i]?.client ?? '',
      location_pt: p.location ?? '',
      location_en: eg[i]?.location ?? '',
      description_pt: p.description ?? '',
      description_en: eg[i]?.description ?? '',
    })),
  }
})
const equipment = C.equipment.map((q) => {
  const p = Q.equipmentPagesPt[q.slug],
    pe = Q.equipmentPagesEn[q.slug],
    en = E.equipmentEn[q.slug]
  return {
    slug: q.slug,
    model: q.model,
    category_pt: q.category,
    category_en: en?.category ?? '',
    image: M(q.file, q.alt, en?.alt),
    intro_pt: runs(p?.intro),
    intro_en: runs(pe?.intro),
    gallery: (p?.gallery ?? []).map((x, i) => ({ image: M(x.file, x.alt, pe?.galleryAlts?.[i]) })),
  }
})
const H = E.homeLabelsEn,
  K = E.contactEn
const options = {
  tagline: C.tagline.map((t, i) => ({
    text_pt: t.text,
    text_en: E.taglineEn[i].text,
    emphasis: t.emphasis ? 1 : 0,
  })),
  label_services_pt: 'SERVIÇOS',
  label_services_en: H.servicesLabel,
  label_about_pt: 'QUEM SOMOS',
  label_about_en: H.aboutLabel,
  label_equipment_pt: 'EQUIPAMENTOS',
  label_equipment_en: H.equipmentLabel,
  label_contact_pt: 'CONTACTOS',
  label_contact_en: H.contactLabel,
  more_pt: 'VER MAIS',
  more_en: E.equipmentLinkLabelEn,
  about: C.aboutBlocks.map((x, i) => {
    const n = E.aboutBlocksEn[i]
    return {
      title_pt: x.title,
      title_en: n.title,
      body_pt: x.paragraphs.join('\n\n'),
      body_en: n.paragraphs.join('\n\n'),
      image: M(x.file, x.alt, n.alt),
      position: x.imagePosition,
      aspect: x.imageAspect,
      rule: x.showRule ? 1 : 0,
    }
  }),
  map_image: M('contact/mapa.png', 'Mapa com as instalações da Mecanitor', E.mapAltEn),
  // Opcional: sem este ficheiro, o telemóvel usa o mapa de secretária.
  map_image_mobile: fs.existsSync(path.join(assets, 'contact/mapa-mobile.png'))
    ? M('contact/mapa-mobile.png', 'Mapa com as instalações da Mecanitor', E.mapAltEn)
    : '',
  locations: C.locations.map((l, i) => ({
    name_pt: l.name,
    dot_color: l.dotColor ?? '',
    name_en: E.locationNamesEn[i],
    address: l.addressLines.map((y) => y.line).join('\n'),
    phone_label: l.phoneLabel,
    phone: l.phone,
    map_url: '',
  })),
  email_label_pt: 'EMAIL GERAL',
  email_label_en: K.generalEmailLabel,
  email: 'geral@mecanitor.com',
  wa_prefix_pt: 'CONTACTE-NOS PELO',
  wa_prefix_en: K.whatsappPrefix,
  wa_label: 'WhatsApp',
  wa_number: '+351 935 344 841',
  form_heading_pt: 'Fale connosco',
  form_heading_en: K.formHeading,
  nav: C.navItems.map((n, i) => ({
    label_pt: n.label,
    label_en: E.navItemsEn[i].label,
    href: n.href,
  })),
  copyright_pt: 'Todos os direitos reservados / MECANITOR',
  copyright_en: E.footerCopyrightEn,
  social: [],
}
const fl = {
  name: 'NOME',
  email: 'E-MAIL',
  message: 'MENSAGEM',
  upload: 'CARREGAR FICHEIROS',
  submit: 'ENVIAR',
}
for (const k in fl) {
  options[`form_${k}_pt`] = fl[k]
  options[`form_${k}_en`] = K.formLabels[k]
}

/** Zip mínimo, sem dependências: funciona igual em Windows, macOS e Linux. */
const zip = (target, entries) => {
  const parts = []
  const central = []
  let offset = 0
  for (const { name, data } of entries) {
    const packed = zlib.deflateRawSync(data)
    const label = Buffer.from(name, 'utf8')
    const meta = Buffer.alloc(26)
    meta.writeUInt16LE(20, 0)
    meta.writeUInt16LE(0x800, 2)
    meta.writeUInt16LE(8, 4)
    meta.writeUInt16LE(0x21, 8)
    meta.writeUInt32LE(zlib.crc32(data), 10)
    meta.writeUInt32LE(packed.length, 14)
    meta.writeUInt32LE(data.length, 18)
    meta.writeUInt16LE(label.length, 22)
    const local = Buffer.concat([Buffer.from('504b0304', 'hex'), meta, label, packed])
    const tail = Buffer.alloc(14)
    tail.writeUInt32LE(offset, 10)
    central.push(Buffer.concat([Buffer.from('504b01021400', 'hex'), meta, tail, label]))
    parts.push(local)
    offset += local.length
  }
  const index = Buffer.concat(central)
  const end = Buffer.alloc(22)
  end.writeUInt32LE(0x06054b50, 0)
  end.writeUInt16LE(entries.length, 8)
  end.writeUInt16LE(entries.length, 10)
  end.writeUInt32LE(index.length, 12)
  end.writeUInt32LE(offset, 16)
  fs.writeFileSync(path.join(dist, target), Buffer.concat([...parts, index, end]))
  console.log(target, entries.length, 'ficheiros')
}

const folder = (dir, prefix) =>
  fs
    .readdirSync(dir, { recursive: true, withFileTypes: true })
    .filter((entry) => entry.isFile())
    .map((entry) => {
      const file = path.join(entry.parentPath, entry.name)
      const name = path.relative(dir, file).split(path.sep).join('/')
      return { name: `${prefix}/${name}`, data: fs.readFileSync(file) }
    })

/** Acima de 1600px só pesa: o site nunca mostra mais do que isso. */
const image = async (file) => {
  const data = fs.readFileSync(path.join(assets, file))
  const { width = 0, height = 0, format } = await sharp(data).metadata()
  if (Math.max(width, height) <= 1600) return data
  const resized = sharp(data).rotate().resize(1600, 1600, { fit: 'inside' })
  return (format === 'png' ? resized.png() : resized.jpeg({ quality: 86 })).toBuffer()
}

fs.rmSync(dist, { recursive: true, force: true })
fs.mkdirSync(dist, { recursive: true })

zip(
  'mecanitor-core.zip',
  folder(path.join(root, 'wordpress/plugins/mecanitor-core'), 'mecanitor-core'),
)
zip('mecanitor-tema.zip', folder(path.join(root, 'wordpress/themes/mecanitor'), 'mecanitor'))

const content = { media, services, equipment, options }
const files = [
  { name: 'mecanitor-import/content.json', data: Buffer.from(JSON.stringify(content)) },
]
for (const file of Object.keys(media)) {
  files.push({ name: `mecanitor-import/media/${file}`, data: await image(file) })
}

// Três partes de tamanho parecido, para o envio pelo painel não falhar.
const groups = [1, 2, 3].map((number) => ({ number, size: 0, files: [] }))
for (const file of files.sort((x, y) => y.data.length - x.data.length)) {
  const smallest = groups.reduce((x, y) => (y.size < x.size ? y : x))
  smallest.size += file.data.length
  smallest.files.push(file)
}
for (const group of groups) zip(`mecanitor-conteudos-${group.number}.zip`, group.files)
