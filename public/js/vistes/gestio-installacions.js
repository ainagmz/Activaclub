// Administració: instal·lacions.
import { api } from '../api.js';
import { html } from '../html.js';
import { mostra, ves } from '../app.js';
import { avisa, buit, camp, confirma, enEnviar } from '../ui.js';

export async function gestioInstallacions() {
    const { installacions } = await api.get('installacions');
    return {
        titol: 'Instal·lacions',
        capcalera: false,
        cos: html`
            <div class="cap-vista"><h1 tabindex="-1">Instal·lacions</h1><a class="btn btn-pista" href="#/gestio/installacions/nova">Nova instal·lació</a></div>
            ${installacions.length === 0 ? buit('Encara no hi ha cap instal·lació.') : html`
            <table class="table table-hover taula-mobil">
                <thead><tr><th scope="col">Nom</th><th scope="col">Tipus</th><th scope="col">Ubicació</th><th scope="col" class="num">Capacitat</th><th scope="col" class="num">Activitats</th><th scope="col"><span class="visually-hidden">Accions</span></th></tr></thead>
                <tbody>${installacions.map((s) => html`<tr>
                    <th scope="row">${s.nom}</th>
                    <td data-camp="Tipus">${s.tipus}</td>
                    <td data-camp="Ubicació">${s.ubicacio ?? 'Sense indicar'}</td>
                    <td data-camp="Capacitat" class="num">${s.capacitat}</td>
                    <td data-camp="Activitats" class="num">${s.num_activitats}</td>
                    <td><div class="accions">
                        <a class="btn btn-secundari btn-petit" href="#/gestio/installacions/${s.id_installacio}" aria-label="Edita ${s.nom}">Edita</a>
                        <button class="btn btn-perill btn-petit" type="button" data-id="${s.id_installacio}" data-nom="${s.nom}" aria-label="Esborra ${s.nom}">Esborra</button>
                    </div></td>
                </tr>`)}</tbody>
            </table>`}`,
        munta(arrel) {
            arrel.querySelectorAll('button[data-id]').forEach((boto) => boto.addEventListener('click', async () => {
                const segur = await confirma({ titol: `Vols esborrar ${boto.dataset.nom}?`, text: 'Només es pot esborrar si no s\'hi fa cap activitat. No es pot desfer.', accio: 'Esborra la instal·lació' });
                if (!segur) return;
                try {
                    avisa((await api.elimina(`installacions/${boto.dataset.id}`)).missatge);
                    mostra();
                } catch (error) {
                    avisa(error.message, true);
                }
            }));
        },
    };
}

export async function formInstallacio(_, id) {
    const nova = id === 'nova';
    const s = nova ? {} : (await api.get(`installacions/${id}`)).installacio;
    const titol = nova ? 'Nova instal·lació' : `Edita ${s.nom}`;
    return {
        titol,
        capcalera: false,
        cos: html`
            <a class="torna" href="#/gestio/installacions">Torna a les instal·lacions</a>
            <h1 tabindex="-1">${titol}</h1>
            <form class="formulari mt-3" id="installacio">
                <div class="row">
                    ${camp({ nom: 'nom', etiqueta: 'Nom', valor: s.nom, required: true, minlength: 2, maxlength: 80 })}
                    ${camp({ nom: 'tipus', etiqueta: 'Tipus', valor: s.tipus, required: true, minlength: 2, maxlength: 40, ajuda: 'Per exemple: sala, pista o piscina.', amplada: 'col-md-7' })}
                    ${camp({ nom: 'capacitat', etiqueta: 'Capacitat (persones)', tipus: 'number', valor: s.capacitat, required: true, min: 1, max: 1000, amplada: 'col-md-5' })}
                    ${camp({ nom: 'ubicacio', etiqueta: 'Ubicació', valor: s.ubicacio, maxlength: 120 })}
                </div>
                <div class="accions"><button class="btn btn-pista" type="submit">${nova ? 'Crea la instal·lació' : 'Desa els canvis'}</button><a class="btn btn-secundari" href="#/gestio/installacions">Cancel·la</a></div>
            </form>`,
        munta: (arrel) => enEnviar(arrel.querySelector('#installacio'), async (dades) => {
            const { missatge } = nova ? await api.post('installacions', dades) : await api.put(`installacions/${id}`, dades);
            avisa(missatge);
            ves('gestio/installacions');
        }),
    };
}
