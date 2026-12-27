// Arrencada i encaminador de la SPA: canvia de vista sense tornar a carregar la pàgina.
import { api } from './api.js';
import { html, pinta } from './html.js';
import { estat, esAdmin } from './estat.js';
import { avisa, buit } from './ui.js';
import { vistaActivitats, vistaDetall } from './vistes/activitats.js';
import { vistaEntra, vistaRegistre } from './vistes/sessio.js';
import { vistaMeves, vistaPerfil } from './vistes/soci.js';
import { gestioActivitats, formActivitat, vistaInscrites } from './vistes/gestio-activitats.js';
import { gestioInstallacions, formInstallacio } from './vistes/gestio-installacions.js';
import { gestioPersones, formPersona } from './vistes/gestio-persones.js';

// patró, vista, rol necessari
const RUTES = [
    [/^activitats$/, vistaActivitats],
    [/^activitats\/(\d+)$/, vistaDetall],
    [/^entra$/, vistaEntra],
    [/^registre$/, vistaRegistre],
    [/^meves$/, vistaMeves, 'soci'],
    [/^perfil$/, vistaPerfil, 'soci'],
    [/^gestio\/activitats$/, gestioActivitats, 'admin'],
    [/^gestio\/activitats\/(nova|\d+)$/, formActivitat, 'admin'],
    [/^gestio\/activitats\/(\d+)\/inscrites$/, vistaInscrites, 'admin'],
    [/^gestio\/installacions$/, gestioInstallacions, 'admin'],
    [/^gestio\/installacions\/(nova|\d+)$/, formInstallacio, 'admin'],
    [/^gestio\/persones$/, gestioPersones, 'admin'],
    [/^gestio\/persones\/(\d+)$/, formPersona, 'admin'],
];

const contenidor = document.getElementById('contingut');
let torn = 0;   // si es canvia de vista abans que acabi de carregar, la resposta vella es descarta

export function ves(cami) {
    if (location.hash === `#/${cami}`) mostra();
    else location.hash = `/${cami}`;
}

export async function mostra({ conservaFocus = false } = {}) {
    const meu = ++torn;
    const [cami, consulta = ''] = location.hash.replace(/^#\/?/, '').split('?');
    const [patro, vista, rol] = RUTES.find(([p]) => p.test(cami || 'activitats')) ?? [];

    try {
        let resultat;
        if (!vista) {
            resultat = { titol: 'No hem trobat aquesta pàgina', cos: buit('L\'enllaç pot ser antic o estar mal escrit.', html`<a class="btn btn-pista" href="#/activitats">Mira les activitats</a>`) };
        } else if (rol && !estat.usuari) {
            sessionStorage.setItem('desti', cami);
            location.replace('#/entra');
            return;
        } else if (rol === 'admin' && !esAdmin()) {
            // Només és comoditat: qui protegeix les dades és l'autorització de l'API
            resultat = { titol: 'No tens accés a aquesta pàgina', cos: buit('Aquesta secció és per a l\'administració del club.') };
        } else {
            contenidor.setAttribute('aria-busy', 'true');
            resultat = await vista(new URLSearchParams(consulta), (cami || 'activitats').match(patro)[1]);
        }
        if (meu !== torn || !resultat) return;

        document.title = `${resultat.titol} · ActivaClub`;
        pintaMenu(cami || 'activitats');
        pinta(contenidor, resultat.capcalera === false ? resultat.cos : html`<h1 tabindex="-1">${resultat.titol}</h1>${resultat.cos}`);
        resultat.munta?.(contenidor);
        if (!conservaFocus) {
            window.scrollTo(0, 0);
            contenidor.querySelector('h1')?.focus();    // el lector de pantalla anuncia la vista nova
        }
    } catch (error) {
        if (meu !== torn) return;
        if (error.codi === 401) return;     // ja se n'ocupa «sessio-caducada»
        if (error.codi === undefined) console.error(error);
        document.title = 'Error · ActivaClub';
        pinta(contenidor, html`<h1 tabindex="-1">No s'ha pogut carregar</h1>${buit(error.codi === undefined ? 'Hi ha hagut un error inesperat.' : error.message, html`<a class="btn btn-pista" href="#/activitats">Torna a les activitats</a>`)}`);
    } finally {
        if (meu === torn) contenidor.removeAttribute('aria-busy');
    }
}

function pintaMenu(cami) {
    const enllac = (desti, text) => html`<li class="nav-item">
        <a class="nav-link" href="#/${desti}"${cami.startsWith(desti) ? html` aria-current="page"` : ''}>${text}</a></li>`;
    const menu = document.getElementById('menu');
    pinta(menu, html`
        <ul class="navbar-nav me-auto">
            ${enllac('activitats', 'Activitats')}
            ${estat.usuari && enllac('meves', 'Les meves activitats')}
            ${esAdmin() && [
                enllac('gestio/activitats', 'Gestiona activitats'),
                enllac('gestio/installacions', 'Instal·lacions'),
                enllac('gestio/persones', 'Persones'),
            ]}
        </ul>
        <ul class="navbar-nav">
            ${estat.usuari
                ? [enllac('perfil', estat.usuari.nom), html`<li class="nav-item"><button class="nav-link" type="button" id="surt">Tanca la sessió</button></li>`]
                : [enllac('entra', 'Entra'), enllac('registre', 'Crea un compte')]}
        </ul>`);
    menu.classList.remove('show');
    document.querySelector('.navbar-toggler').setAttribute('aria-expanded', 'false');
    menu.querySelector('#surt')?.addEventListener('click', async () => {
        try {
            const { missatge } = await api.elimina('sessio');
            estat.usuari = null;
            avisa(missatge);
            ves('activitats');
        } catch (error) {
            avisa(error.message, true);
        }
    });
}

document.getElementById('salta').addEventListener('click', (e) => {
    e.preventDefault();     // el # és de l'encaminador
    contenidor.focus();
});
window.addEventListener('hashchange', () => mostra());
window.addEventListener('sessio-caducada', () => {
    if (!estat.usuari) return;
    estat.usuari = null;
    sessionStorage.setItem('desti', location.hash.replace(/^#\/?/, ''));
    ves('entra');
    setTimeout(() => avisa('La sessió ha caducat. Torna a entrar.', true));
});

try {
    estat.usuari = (await api.get('sessio')).usuari;
} catch (error) {
    avisa(error.message, true);
}
mostra({ conservaFocus: true });
