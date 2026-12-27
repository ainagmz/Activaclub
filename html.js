// Plantilles HTML segures. Tot valor inserit amb ${…} s'escapa automàticament,
// de manera que el text escrit per una persona no es pot executar mai com a codi (XSS).

class HtmlSegur {
    constructor(text) { this.text = text; }
    toString() { return this.text; }
}

const ENTITATS = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };

export function escapa(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, (c) => ENTITATS[c]);
}

function converteix(valor) {
    if (valor instanceof HtmlSegur) return valor.text;              // ja ha passat per html``
    if (Array.isArray(valor)) return valor.map(converteix).join('');
    if (valor === false || valor === null || valor === undefined) return '';
    return escapa(valor);
}

export function html(trossos, ...valors) {
    return new HtmlSegur(trossos.reduce((tot, tros, i) => tot + converteix(valors[i - 1]) + tros));
}

export function pinta(element, contingut) {
    if (!(contingut instanceof HtmlSegur)) throw new TypeError('Només es pot pintar contingut creat amb html``');
    element.innerHTML = contingut.text;
}
