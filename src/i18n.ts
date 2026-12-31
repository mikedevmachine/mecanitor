/**
 * Idiomas do site público. Tem de coincidir com `localization.locales`
 * em `src/payload.config.ts`.
 */
export const locales = ['pt', 'en'] as const

export type Locale = (typeof locales)[number]

export const defaultLocale: Locale = 'pt'

export const localeNames: Record<Locale, string> = {
  pt: 'Português',
  en: 'English',
}

/** Código curto mostrado no selector de idioma. */
export const localeShortNames: Record<Locale, string> = {
  pt: 'PT',
  en: 'EN',
}

/** Atributo `lang` do documento. */
export const htmlLang: Record<Locale, string> = {
  pt: 'pt-PT',
  en: 'en',
}

export const isLocale = (value: string): value is Locale =>
  (locales as readonly string[]).includes(value)

/**
 * Resolve o `href` de um item de navegação do CMS. Os caminhos internos ficam
 * guardados sem idioma (`/portfolio`) para servirem os dois; as âncoras e os
 * endereços externos passam como estão.
 */
export const navHref = (href: string, locale: Locale) =>
  href.startsWith('/') && !href.startsWith('//') ? `/${locale}${href}` : href

/**
 * Textos da interface que não vivem no CMS (rótulos de acessibilidade,
 * mensagens do formulário e afins).
 */
export const ui = {
  pt: {
    skipToContent: 'Saltar para o conteúdo',
    home: 'Mecanitor — página inicial',
    openMenu: 'Abrir menu',
    closeMenu: 'Fechar menu',
    mainNav: 'Navegação principal',
    languageNav: 'Idioma',
    switchTo: (language: string) => `Ver em ${language}`,
    socialLinks: 'Redes sociais',
    socialEmail: 'E-mail',
    whatsappAria: 'Contactar por WhatsApp',
    formSending: 'A enviar…',
    formSuccess: 'Mensagem enviada. Entraremos em contacto brevemente.',
    formFilesChosen: (count: number) =>
      count === 1 ? '1 ficheiro escolhido' : `${count} ficheiros escolhidos`,
    formFileHint: 'Até 5 ficheiros, 3 MB cada e 4 MB no total.',
    serviceNav: 'Navegação entre serviços',
    previousService: 'Serviço anterior',
    nextService: 'Serviço seguinte',
    backToServices: 'Voltar aos serviços',
    equipmentNav: 'Navegação entre equipamentos',
    previousEquipment: 'Equipamento anterior',
    nextEquipment: 'Equipamento seguinte',
    galleryOpen: 'Ver em detalhe',
    galleryClose: 'Fechar',
    galleryPrevious: 'Imagem anterior',
    galleryNext: 'Imagem seguinte',
    galleryDialog: 'Detalhe do trabalho',
    galleryClient: 'Cliente',
    galleryLocation: 'Localização',
    galleryDescription: 'Descrição',
    portfolioTitle: 'Portfólio',
    portfolioEmpty: 'Ainda não há trabalhos publicados.',
    sliderNav: (service: string) => `Trabalhos de ${service}`,
    sliderPrevious: 'Fotografias anteriores',
    sliderNext: 'Fotografias seguintes',
    /* `{n}` é substituído no cliente — funções não atravessam a fronteira. */
    sliderGoTo: 'Ir para o grupo {n}',
    formErrors: {
      missingFields: 'Preencha o nome, o e-mail e a mensagem.',
      invalidEmail: 'Indique um endereço de e-mail válido.',
      tooManyFiles: 'Anexe no máximo 5 ficheiros.',
      fileTooLarge: 'Cada ficheiro tem de ter menos de 3 MB, e os anexos menos de 4 MB no total.',
      failed: 'Não foi possível enviar a mensagem. Tente novamente.',
    },
  },
  en: {
    skipToContent: 'Skip to content',
    home: 'Mecanitor — home',
    openMenu: 'Open menu',
    closeMenu: 'Close menu',
    mainNav: 'Main navigation',
    languageNav: 'Language',
    switchTo: (language: string) => `View in ${language}`,
    socialLinks: 'Social links',
    socialEmail: 'Email',
    whatsappAria: 'Contact us on WhatsApp',
    formSending: 'Sending…',
    formSuccess: 'Message sent. We will get back to you shortly.',
    formFilesChosen: (count: number) =>
      count === 1 ? '1 file selected' : `${count} files selected`,
    formFileHint: 'Up to 5 files, 3 MB each and 4 MB in total.',
    serviceNav: 'Service navigation',
    previousService: 'Previous service',
    nextService: 'Next service',
    backToServices: 'Back to services',
    equipmentNav: 'Equipment navigation',
    previousEquipment: 'Previous equipment',
    nextEquipment: 'Next equipment',
    galleryOpen: 'View in detail',
    galleryClose: 'Close',
    galleryPrevious: 'Previous image',
    galleryNext: 'Next image',
    galleryDialog: 'Project detail',
    galleryClient: 'Client',
    galleryLocation: 'Location',
    galleryDescription: 'Description',
    portfolioTitle: 'Portfolio',
    portfolioEmpty: 'No work has been published yet.',
    sliderNav: (service: string) => `${service} projects`,
    sliderPrevious: 'Previous photos',
    sliderNext: 'Next photos',
    sliderGoTo: 'Go to group {n}',
    formErrors: {
      missingFields: 'Please fill in your name, e-mail and message.',
      invalidEmail: 'Please enter a valid e-mail address.',
      tooManyFiles: 'Attach no more than 5 files.',
      fileTooLarge: 'Each file must be under 3 MB, and all attachments under 4 MB in total.',
      failed: 'The message could not be sent. Please try again.',
    },
  },
} satisfies Record<Locale, Record<string, unknown>>

export type UiStrings = (typeof ui)[Locale]
