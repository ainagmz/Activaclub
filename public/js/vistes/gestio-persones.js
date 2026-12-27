// Administració: persones usuàries.
import { api } from '../api.js';
import { html } from '../html.js';
import { estat } from '../estat.js';
import { ves } from '../app.js';
import { avisa, buit, camp, casella, confirma, enEnviar, paginacio } from '../ui.js';
import { campsPersonals } from './sessio.js';

export async function gestioPersones(filtres) {
    const cerca = filtres.get('cerca') ?? '';
    const llista = await api.get('usuaris', { cerca, pagina: filtres.get('pagina') });
    return {
        titol: 'Persones',
        cos: html`
            <form class="d-flex gap-2 align-items-end mb-3 formulari-estret" id="cerca" role="search">
                <div class="flex-grow-1"><label class="form-label" for="q">Cerca per nom o correu</label>
                    <input class="form-control" type="search" id="q" name="cerca" value="${cerca}" maxlength="80"></div>
                <button class="btn btn-secundari" type="submit">Cerca</button>
            </form>
            ${llista.total === 0 ? buit('No hem trobat ningú amb aquesta cerca.', html`<a class="btn btn-secundari" href="#/gestio/persones">Mostra tothom</a>`) : html`
            <table class="table table-hover taula-mobil">
                <thead><tr><th scope="col">Persona</th><th scope="col">Correu</th><th scope="col">Rol</th><th scope="col" class="num">Inscripcions</th><th scope="col"><span class="visually-hidden">Accions</span></th></tr></thead>
                <tbody>${llista.usuaris.map((u) => html`<tr>
                    <th scope="row"><span>${u.nom} ${u.cognoms} ${!u.actiu && html`<span class="etiqueta inactiva">Desactivada</span>`}</span></th>
                    <td data-camp="Correu">${u.email}</td>
                    <td data-camp="Rol">${u.rol === 'admin' ? 'Administració' : 'Sòcia'}</td>
                    <td data-camp="Inscripcions" class="num">${u.inscripcions_actives}</td>
                    <td><div class="accions"><a class="btn btn-secundari btn-petit" href="#/gestio/persones/${u.id_usuari}" aria-label="Edita ${u.nom} ${u.cognoms}">Edita</a></div></td>
                </tr>`)}</tbody>
            </table>
            ${paginacio(llista, (p) => `#/gestio/persones?${new URLSearchParams({ cerca, pagina: p })}`)}`}`,
        munta: (arrel) => arrel.querySelector('#cerca').addEventListener('submit', (e) => {
            e.preventDefault();
            ves(`gestio/persones?${new URLSearchParams({ cerca: e.target.elements.cerca.value })}`);
        }),
    };
}

export async function formPersona(_, id) {
    const { usuari: u } = await api.get(`usuaris/${id}`);
    const titol = `Edita ${u.nom} ${u.cognoms}`;
    return {
        titol,
        capcalera: false,
        cos: html`
            <a class="torna" href="#/gestio/persones">Torna a les persones</a>
            <h1 tabindex="-1">${titol}</h1>
            <form class="formulari mt-3" id="persona">
                <div class="row">
                    ${campsPersonals(u)}
                    ${camp({ nom: 'rol', etiqueta: 'Rol', valor: u.rol, required: true, opcions: [['soci', 'Persona sòcia'], ['admin', 'Administració']] })}
                    ${casella({ nom: 'actiu', etiqueta: 'Compte actiu', marcada: Boolean(u.actiu) })}
                </div>
                <div class="accions"><button class="btn btn-pista" type="submit">Desa els canvis</button><a class="btn btn-secundari" href="#/gestio/persones">Cancel·la</a></div>
            </form>`,
        munta: (arrel) => enEnviar(arrel.querySelector('#persona'), async (dades) => {
            if (u.actiu && !dades.actiu && !await confirma({
                titol: `Vols desactivar ${u.nom} ${u.cognoms}?`,
                text: 'No podrà entrar i se li cancel·laran les inscripcions actives. Podràs reactivar el compte més endavant.',
                accio: 'Desactiva el compte',
            })) return;
            const { missatge } = await api.put(`usuaris/${id}`, dades);
            if (Number(id) === estat.usuari.id_usuari) estat.usuari = (await api.get('sessio')).usuari;
            avisa(missatge);
            ves('gestio/persones');
        }),
    };
}
