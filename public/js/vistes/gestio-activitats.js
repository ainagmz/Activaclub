// Administració: activitats i persones inscrites.
import { api } from '../api.js';
import { html } from '../html.js';
import { mostra, ves } from '../app.js';
import { avisa, buit, camp, casella, confirma, data, DIES, enEnviar, hora, paginacio } from '../ui.js';

export async function gestioActivitats(filtres) {
    const llista = await api.get('activitats', { totes: 1, pagina: filtres.get('pagina') });
    return {
        titol: 'Gestiona les activitats',
        capcalera: false,
        cos: html`
            <div class="cap-vista"><h1 tabindex="-1">Gestiona les activitats</h1><a class="btn btn-pista" href="#/gestio/activitats/nova">Nova activitat</a></div>
            ${llista.total === 0 ? buit('Encara no hi ha cap activitat.') : html`
            <table class="table table-hover taula-mobil">
                <thead><tr><th scope="col">Activitat</th><th scope="col">Horari</th><th scope="col">Instal·lació</th><th scope="col" class="num">Ocupació</th><th scope="col"><span class="visually-hidden">Accions</span></th></tr></thead>
                <tbody>${llista.activitats.map((a) => html`<tr>
                    <th scope="row"><span>${a.nom} ${!a.actiu && html`<span class="etiqueta inactiva">Inactiva</span>`}</span></th>
                    <td data-camp="Horari">${DIES[a.dia_setmana]}, ${hora(a.hora_inici)}</td>
                    <td data-camp="Instal·lació">${a.installacio}</td>
                    <td data-camp="Ocupació" class="num">${a.places_ocupades} de ${a.places_max}</td>
                    <td><div class="accions">
                        <a class="btn btn-secundari btn-petit" href="#/gestio/activitats/${a.id_activitat}/inscrites" aria-label="Persones inscrites a ${a.nom}">Inscrites</a>
                        <a class="btn btn-secundari btn-petit" href="#/gestio/activitats/${a.id_activitat}" aria-label="Edita ${a.nom}">Edita</a>
                        <button class="btn btn-perill btn-petit" type="button" data-id="${a.id_activitat}" data-nom="${a.nom}" data-inscrites="${a.places_ocupades}" aria-label="Esborra ${a.nom}">Esborra</button>
                    </div></td>
                </tr>`)}</tbody>
            </table>
            ${paginacio(llista, (p) => `#/gestio/activitats?pagina=${p}`)}`}`,
        munta(arrel) {
            arrel.querySelectorAll('button[data-id]').forEach((boto) => boto.addEventListener('click', async () => {
                const n = Number(boto.dataset.inscrites);
                const segur = await confirma({
                    titol: `Vols esborrar ${boto.dataset.nom}?`,
                    text: n > 0 ? `També s'eliminaran les inscripcions de ${n === 1 ? '1 persona' : `${n} persones`}. No es pot desfer.` : 'No hi ha ningú inscrit. No es pot desfer.',
                    accio: 'Esborra l\'activitat',
                });
                if (!segur) return;
                try {
                    avisa((await api.elimina(`activitats/${boto.dataset.id}`)).missatge);
                } catch (error) {
                    avisa(error.message, true);
                }
                mostra();
            }));
        },
    };
}

export async function formActivitat(_, id) {
    const nova = id === 'nova';
    const [{ installacions }, { categories }, { activitat: a }] = await Promise.all([
        api.get('installacions'),
        api.get('activitats'),
        nova ? { activitat: { actiu: 1, durada_min: 60 } } : api.get(`activitats/${id}`),
    ]);
    const titol = nova ? 'Nova activitat' : `Edita ${a.nom}`;
    return {
        titol,
        capcalera: false,
        cos: html`
            <a class="torna" href="#/gestio/activitats">Torna a la gestió d'activitats</a>
            <h1 tabindex="-1">${titol}</h1>
            <form class="formulari mt-3" id="activitat">
                <div class="row">
                    ${camp({ nom: 'nom', etiqueta: 'Nom', valor: a.nom, required: true, minlength: 2, maxlength: 80, amplada: 'col-md-7' })}
                    ${camp({ nom: 'categoria', etiqueta: 'Categoria', valor: a.categoria, required: true, minlength: 2, maxlength: 40, list: 'categories', amplada: 'col-md-5' })}
                    <datalist id="categories">${categories.map((c) => html`<option value="${c}">`)}</datalist>
                    ${camp({ nom: 'descripcio', etiqueta: 'Descripció', tipus: 'textarea', valor: a.descripcio, maxlength: 1000 })}
                    ${camp({ nom: 'id_installacio', etiqueta: 'Instal·lació', valor: a.id_installacio, required: true, opcions: [['', 'Tria una instal·lació'], ...installacions.map((s) => [s.id_installacio, `${s.nom} (capacitat: ${s.capacitat})`])] })}
                    ${camp({ nom: 'dia_setmana', etiqueta: 'Dia', valor: a.dia_setmana, required: true, opcions: [['', 'Tria un dia'], ...DIES.slice(1).map((d, i) => [i + 1, d])], amplada: 'col-md-4' })}
                    ${camp({ nom: 'hora_inici', etiqueta: 'Hora d\'inici', tipus: 'time', valor: a.hora_inici?.slice(0, 5), required: true, amplada: 'col-6 col-md-4' })}
                    ${camp({ nom: 'durada_min', etiqueta: 'Durada (minuts)', tipus: 'number', valor: a.durada_min, required: true, min: 15, max: 240, amplada: 'col-6 col-md-4' })}
                    ${camp({ nom: 'places_max', etiqueta: 'Places', tipus: 'number', valor: a.places_max, required: true, min: 1, max: 1000, amplada: 'col-6 col-md-4' })}
                    ${camp({ nom: 'preu_mensual', etiqueta: 'Preu mensual (€)', tipus: 'number', valor: a.preu_mensual, required: true, min: 0, max: 999.99, step: 0.01, amplada: 'col-6 col-md-4' })}
                    ${casella({ nom: 'actiu', etiqueta: 'Visible per a les persones sòcies', marcada: Boolean(a.actiu) })}
                </div>
                <div class="accions"><button class="btn btn-pista" type="submit">${nova ? 'Crea l\'activitat' : 'Desa els canvis'}</button><a class="btn btn-secundari" href="#/gestio/activitats">Cancel·la</a></div>
            </form>`,
        munta: (arrel) => enEnviar(arrel.querySelector('#activitat'), async (dades) => {
            const { missatge } = nova ? await api.post('activitats', dades) : await api.put(`activitats/${id}`, dades);
            avisa(missatge);
            ves('gestio/activitats');
        }),
    };
}

export async function vistaInscrites(_, id) {
    const { activitat: a, persones } = await api.get(`activitats/${id}/inscripcions`);
    return {
        titol: `Persones inscrites a ${a.nom}`,
        capcalera: false,
        cos: html`
            <a class="torna" href="#/gestio/activitats">Torna a la gestió d'activitats</a>
            <h1 tabindex="-1">Persones inscrites a ${a.nom}</h1>
            <p class="intro">${DIES[a.dia_setmana]}, ${hora(a.hora_inici)} · ${a.installacio} · ${a.places_ocupades} de ${a.places_max} places ocupades</p>
            ${persones.length === 0 ? buit('Encara no hi ha ningú inscrit.') : html`
            <table class="table taula-mobil">
                <thead><tr><th scope="col">Persona</th><th scope="col">Correu</th><th scope="col">Telèfon</th><th scope="col">Inscripció</th><th scope="col"><span class="visually-hidden">Accions</span></th></tr></thead>
                <tbody>${persones.map((p) => html`<tr>
                    <th scope="row">${p.nom} ${p.cognoms}</th>
                    <td data-camp="Correu">${p.email}</td>
                    <td data-camp="Telèfon">${p.telefon ?? 'Sense telèfon'}</td>
                    <td data-camp="Inscripció">${data(p.data_inscripcio)}</td>
                    <td><div class="accions"><button class="btn btn-perill btn-petit" type="button" data-id="${p.id_inscripcio}" data-nom="${p.nom} ${p.cognoms}" aria-label="Dona de baixa ${p.nom} ${p.cognoms}">Dona de baixa</button></div></td>
                </tr>`)}</tbody>
            </table>`}`,
        munta(arrel) {
            arrel.querySelectorAll('button[data-id]').forEach((boto) => boto.addEventListener('click', async () => {
                const segur = await confirma({ titol: `Vols donar de baixa ${boto.dataset.nom}?`, text: `Deixarà d'estar a ${a.nom} i la plaça quedarà lliure.`, accio: 'Dona de baixa' });
                if (!segur) return;
                try {
                    avisa((await api.elimina(`inscripcions/${boto.dataset.id}`)).missatge);
                } catch (error) {
                    avisa(error.message, true);
                }
                mostra();
            }));
        },
    };
}
