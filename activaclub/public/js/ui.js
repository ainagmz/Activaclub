// Peces d'interfície compartides: avisos, confirmacions, formularis i formats.
import { html, pinta } from './html.js';

export const DIES = ['', 'Dilluns', 'Dimarts', 'Dimecres', 'Dijous', 'Divendres', 'Dissabte', 'Diumenge'];
export const hora = (h) => h.slice(0, 5);
export const preu = (p) => (Number(p) === 0 ? 'Gratuïta' : `${Number(p).toLocaleString('ca-ES', { minimumFractionDigits: 2 })} € al mes`);
export const data = (d) => new Date(d.replace(' ', 'T')).toLocaleDateString('ca-ES', { day: 'numeric', month: 'long', year: 'numeric' });

// ——— Avisos ———
export function avisa(missatge, esError = false) {
    const zona = document.getElementById('avisos');
    const avis = document.createElement('div');
    avis.className = esError ? 'avis error' : 'avis';
    pinta(avis, html`<span>${missatge}</span><button type="button" aria-label="Tanca l'avís">×</button>`);
    avis.querySelector('button').addEventListener('click', () => avis.remove());
    zona.replaceChildren(avis);
    setTimeout(() => avis.remove(), esError ? 10000 : 6000);
}

// ——— Confirmació abans d'esborrar ———
export function confirma({ titol, text, accio }) {
    const dialeg = document.getElementById('confirmacio');
    dialeg.querySelector('#confirmacio-titol').textContent = titol;
    dialeg.querySelector('#confirmacio-text').textContent = text;
    const si = dialeg.querySelector('#confirmacio-si');
    si.textContent = accio;
    const modal = window.bootstrap.Modal.getOrCreateInstance(dialeg);
    return new Promise((resol) => {
        let resposta = false;
        si.onclick = () => { resposta = true; modal.hide(); };
        dialeg.addEventListener('hidden.bs.modal', () => resol(resposta), { once: true });
        modal.show();
    });
}

// ——— Formularis ———
export function camp({ nom, etiqueta, tipus = 'text', valor = '', ajuda = '', opcions = null, amplada = 'col-12', ...atributs }) {
    const id = `camp-${nom}`;
    const descrit = `${id}-error${ajuda ? ` ${id}-ajuda` : ''}`;
    const extra = Object.entries(atributs).filter(([, v]) => v !== false && v != null)
        .map(([k, v]) => html` ${k}="${v === true ? '' : v}"`);
    let control;
    if (opcions) {
        control = html`<select class="form-select" id="${id}" name="${nom}" aria-describedby="${descrit}"${extra}>
            ${opcions.map(([v, text]) => html`<option value="${v}"${String(v) === String(valor ?? '') ? html` selected` : ''}>${text}</option>`)}
        </select>`;
    } else if (tipus === 'textarea') {
        control = html`<textarea class="form-control" id="${id}" name="${nom}" rows="4" aria-describedby="${descrit}"${extra}>${valor}</textarea>`;
    } else {
        control = html`<input class="form-control" type="${tipus}" id="${id}" name="${nom}" value="${valor}" aria-describedby="${descrit}"${extra}>`;
    }
    return html`<div class="${amplada}">
        <label class="form-label" for="${id}">${etiqueta}${atributs.required ? '' : html` <span class="ajuda fw-normal">(opcional)</span>`}</label>
        ${control}
        ${ajuda && html`<div class="ajuda" id="${id}-ajuda">${ajuda}</div>`}
        <div class="invalid-feedback" id="${id}-error"></div>
    </div>`;
}

export function casella({ nom, etiqueta, marcada = false }) {
    return html`<div class="col-12"><div class="form-check">
        <input class="form-check-input" type="checkbox" id="camp-${nom}" name="${nom}"${marcada ? html` checked` : ''}>
        <label class="form-check-label" for="camp-${nom}">${etiqueta}</label>
    </div></div>`;
}

export function llegeix(formulari) {
    const dades = Object.fromEntries(new FormData(formulari));
    formulari.querySelectorAll('input[type=checkbox]').forEach((c) => { dades[c.name] = c.checked; });
    return dades;
}

function missatgeNatiu(control) {
    const v = control.validity;
    if (v.valueMissing) return 'Aquest camp és obligatori.';
    if (v.typeMismatch) return 'Escriu un correu vàlid, per exemple nom@domini.cat.';
    if (v.tooShort) return `Ha de tenir com a mínim ${control.minLength} caràcters.`;
    if (v.rangeUnderflow || v.rangeOverflow) {
        return control.type === 'date' ? 'Revisa la data: cal tenir com a mínim 16 anys.' : `Ha de ser un valor entre ${control.min} i ${control.max}.`;
    }
    return 'Revisa aquest camp.';
}

function marca(formulari, errors) {
    formulari.querySelectorAll('.is-invalid').forEach((c) => { c.classList.remove('is-invalid'); c.removeAttribute('aria-invalid'); });
    let primer = null;
    for (const [nom, missatge] of Object.entries(errors)) {
        const control = formulari.elements[nom];
        if (!control) continue;
        control.classList.add('is-invalid');
        control.setAttribute('aria-invalid', 'true');
        const zona = document.getElementById(`${control.id}-error`);
        if (zona) zona.textContent = missatge;
        primer ??= control;
    }
    primer?.focus();
}

/** Valida al client, envia i mostra els errors del servidor al costat de cada camp. */
export function enEnviar(formulari, envia) {
    formulari.noValidate = true;
    formulari.addEventListener('submit', async (e) => {
        e.preventDefault();
        const dolents = [...formulari.elements].filter((c) => c.name && !c.checkValidity());
        marca(formulari, Object.fromEntries(dolents.map((c) => [c.name, missatgeNatiu(c)])));
        if (dolents.length) return;

        const boto = formulari.querySelector('[type=submit]');
        boto.disabled = true;           // evita enviaments dobles
        try {
            await envia(llegeix(formulari));
        } catch (error) {
            if (error.errors === undefined) throw error;
            marca(formulari, error.errors);
            avisa(error.message, true);
        } finally {
            boto.disabled = false;
        }
    });
}

// ——— Peces de vista ———
export function places(a) {
    const lliures = a.places_max - a.places_ocupades;
    return html`<div class="places">
        <progress class="barra" max="${a.places_max}" value="${a.places_ocupades}" aria-hidden="true"></progress>
        ${lliures > 0
            ? html`<span>${lliures} ${lliures === 1 ? 'plaça lliure' : 'places lliures'} de ${a.places_max}</span>`
            : html`<span class="complet">Complet</span>`}
    </div>`;
}

export function paginacio({ pagina, pagines }, enllac) {
    if (pagines <= 1) return '';
    return html`<nav class="pagines" aria-label="Pàgines">
        ${pagina > 1 && html`<a class="btn btn-secundari" href="${enllac(pagina - 1)}">Anterior</a>`}
        <span>Pàgina ${pagina} de ${pagines}</span>
        ${pagina < pagines && html`<a class="btn btn-secundari" href="${enllac(pagina + 1)}">Següent</a>`}
    </nav>`;
}

export const buit = (text, accio = '') => html`<div class="buit"><p>${text}</p>${accio}</div>`;
