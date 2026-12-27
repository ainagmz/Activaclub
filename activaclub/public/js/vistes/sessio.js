// Inici de sessió i registre.
import { api } from '../api.js';
import { html } from '../html.js';
import { estat } from '../estat.js';
import { ves } from '../app.js';
import { avisa, camp, enEnviar } from '../ui.js';

function entra({ usuari, missatge }) {
    estat.usuari = usuari;
    avisa(missatge);
    const desti = sessionStorage.getItem('desti') ?? (usuari.rol === 'admin' ? 'gestio/activitats' : 'activitats');
    sessionStorage.removeItem('desti');
    ves(desti);
}

export async function vistaEntra() {
    if (estat.usuari) { ves('activitats'); return null; }
    return {
        titol: 'Inicia la sessió',
        cos: html`
            <form class="formulari formulari-estret mt-3" id="entra">
                <div class="row">
                    ${camp({ nom: 'email', etiqueta: 'Correu electrònic', tipus: 'email', required: true, autocomplete: 'username', maxlength: 120 })}
                    ${camp({ nom: 'contrasenya', etiqueta: 'Contrasenya', tipus: 'password', required: true, autocomplete: 'current-password' })}
                </div>
                <div class="accions"><button class="btn btn-pista" type="submit">Entra</button></div>
            </form>
            <p class="mt-4">Encara no tens compte? <a href="#/registre">Crea'n un</a></p>`,
        munta: (arrel) => enEnviar(arrel.querySelector('#entra'), async (dades) => entra(await api.post('sessio', dades))),
    };
}

/** Camps personals compartits pel registre, el perfil i la fitxa d'administració. */
export function campsPersonals(u = {}) {
    const limit = new Date();
    limit.setFullYear(limit.getFullYear() - 16);
    const max = `${limit.getFullYear()}-${String(limit.getMonth() + 1).padStart(2, '0')}-${String(limit.getDate()).padStart(2, '0')}`;
    return [
        camp({ nom: 'nom', etiqueta: 'Nom', valor: u.nom, required: true, maxlength: 50, autocomplete: 'given-name', amplada: 'col-md-5' }),
        camp({ nom: 'cognoms', etiqueta: 'Cognoms', valor: u.cognoms, required: true, maxlength: 100, autocomplete: 'family-name', amplada: 'col-md-7' }),
        camp({ nom: 'email', etiqueta: 'Correu electrònic', tipus: 'email', valor: u.email, required: true, maxlength: 120, autocomplete: 'email' }),
        camp({ nom: 'data_naixement', etiqueta: 'Data de naixement', tipus: 'date', valor: u.data_naixement, required: true, max, autocomplete: 'bday', amplada: 'col-md-6', ajuda: 'Cal tenir 16 anys o més.' }),
        camp({ nom: 'telefon', etiqueta: 'Telèfon', tipus: 'tel', valor: u.telefon, maxlength: 20, autocomplete: 'tel', amplada: 'col-md-6' }),
    ];
}

export async function vistaRegistre() {
    if (estat.usuari) { ves('activitats'); return null; }
    return {
        titol: 'Crea un compte',
        cos: html`
            <p class="intro">Amb el compte et pots inscriure a les activitats i donar-te'n de baixa quan vulguis.</p>
            <form class="formulari" id="registre">
                <div class="row">
                    ${campsPersonals()}
                    ${camp({ nom: 'contrasenya', etiqueta: 'Contrasenya', tipus: 'password', required: true, minlength: 8, maxlength: 72, autocomplete: 'new-password', ajuda: 'Mínim 8 caràcters.' })}
                </div>
                <div class="accions"><button class="btn btn-pista" type="submit">Crea el compte</button></div>
            </form>
            <p class="mt-4">Ja en tens un? <a href="#/entra">Inicia la sessió</a></p>`,
        munta: (arrel) => enEnviar(arrel.querySelector('#registre'), async (dades) => entra(await api.post('usuaris', dades))),
    };
}
