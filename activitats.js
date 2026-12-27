// Catàleg públic i fitxa de cada activitat.
import { api } from '../api.js';
import { html } from '../html.js';
import { estat } from '../estat.js';
import { mostra } from '../app.js';
import { avisa, buit, confirma, DIES, hora, llegeix, paginacio, places, preu } from '../ui.js';

export async function vistaActivitats(filtres) {
    const actuals = Object.fromEntries(filtres);
    const [llista, { installacions }, meves] = await Promise.all([
        api.get('activitats', actuals),
        api.get('installacions'),
        estat.usuari ? api.get('inscripcions/meves') : { activitats: [] },
    ]);
    const inscrites = new Set(meves.activitats.map((a) => a.id_activitat));
    const dies = Map.groupBy ? Map.groupBy(llista.activitats, (a) => a.dia_setmana) : agrupa(llista.activitats);

    const opcio = (valor, text, triat) => html`<option value="${valor}"${String(valor) === triat ? html` selected` : ''}>${text}</option>`;
    const cos = html`
        <p class="intro">Tria una activitat per veure'n els detalls i inscriure-t'hi.</p>
        <form class="filtres" id="filtres" role="search" aria-label="Filtra les activitats">
            <div class="ample"><label class="form-label" for="f-cerca">Cerca pel nom</label>
                <input class="form-control" type="search" id="f-cerca" name="cerca" value="${actuals.cerca}" maxlength="80"></div>
            <div><label class="form-label" for="f-dia">Dia</label>
                <select class="form-select" id="f-dia" name="dia">${opcio('', 'Tots', actuals.dia ?? '')}${DIES.slice(1).map((d, i) => opcio(i + 1, d, actuals.dia))}</select></div>
            <div><label class="form-label" for="f-categoria">Categoria</label>
                <select class="form-select" id="f-categoria" name="categoria">${opcio('', 'Totes', actuals.categoria ?? '')}${llista.categories.map((c) => opcio(c, c, actuals.categoria))}</select></div>
            <div class="ample"><label class="form-label" for="f-installacio">Instal·lació</label>
                <select class="form-select" id="f-installacio" name="installacio">${opcio('', 'Totes', actuals.installacio ?? '')}${installacions.map((s) => opcio(s.id_installacio, s.nom, actuals.installacio))}</select></div>
            <div class="form-check ample ms-1"><input class="form-check-input" type="checkbox" id="f-lliures" name="lliures"${actuals.lliures ? html` checked` : ''}>
                <label class="form-check-label" for="f-lliures">Només amb places lliures</label></div>
        </form>
        <p class="visually-hidden" role="status">${llista.total} activitats trobades</p>
        ${llista.total === 0
            ? html`<div class="mt-4">${buit('Cap activitat coincideix amb aquests filtres.', html`<a class="btn btn-secundari" href="#/activitats">Treu els filtres</a>`)}</div>`
            : [...dies].map(([dia, sessions]) => html`
                <section class="dia"><h2>${DIES[dia]}</h2>
                    <ul class="horari">${sessions.map((a) => html`
                        <li class="sessio">
                            <span class="hora">${hora(a.hora_inici)}</span>
                            <h3><a href="#/activitats/${a.id_activitat}">${a.nom}</a> ${inscrites.has(a.id_activitat) && html`<span class="etiqueta meva">T'hi has inscrit</span>`}</h3>
                            <span class="detalls">${a.installacio} · ${a.durada_min} min · ${preu(a.preu_mensual)}</span>
                            ${places(a)}
                        </li>`)}
                    </ul>
                </section>`)}
        ${paginacio(llista, (p) => `#/activitats?${new URLSearchParams({ ...actuals, pagina: p })}`)}`;

    return {
        titol: 'Activitats',
        cos,
        munta(arrel) {
            const formulari = arrel.querySelector('#filtres');
            const aplica = () => {
                const dades = llegeix(formulari);
                dades.lliures = dades.lliures ? '1' : '';
                const consulta = new URLSearchParams(Object.entries(dades).filter(([, v]) => v !== ''));
                history.replaceState(null, '', `#/activitats${consulta.size ? `?${consulta}` : ''}`);
                const actiu = document.activeElement?.id;
                mostra({ conservaFocus: true }).then(() => {
                    // En repintar la vista es perd el focus: el tornem al filtre que s'estava fent servir
                    if (document.activeElement === document.body) document.getElementById(actiu)?.focus();
                });
            };
            formulari.addEventListener('change', aplica);
            formulari.addEventListener('submit', (e) => { e.preventDefault(); aplica(); });
        },
    };
}

function agrupa(activitats) {
    const dies = new Map();
    activitats.forEach((a) => dies.set(a.dia_setmana, [...(dies.get(a.dia_setmana) ?? []), a]));
    return dies;
}

export async function vistaDetall(_, id) {
    const { activitat: a, inscrita } = await api.get(`activitats/${id}`);
    const complet = a.places_ocupades >= a.places_max;

    let accio;
    if (inscrita) accio = html`<p class="mb-0 mt-3"><span class="etiqueta meva">T'hi has inscrit</span></p><button class="btn btn-perill" type="button" id="baixa">Dona't de baixa</button>`;
    else if (!a.actiu) accio = html`<p class="mb-0 mt-3">Aquesta activitat no és visible per a les persones sòcies.</p>`;
    else if (complet) accio = html`<button class="btn btn-pista" type="button" disabled>No queden places</button>`;
    else if (!estat.usuari) accio = html`<a class="btn btn-pista" href="#/entra" id="entra">Entra per inscriure-t'hi</a>`;
    else accio = html`<button class="btn btn-pista" type="button" id="inscriu">Inscriu-m'hi</button>`;

    return {
        titol: a.nom,
        capcalera: false,
        cos: html`
            <a class="torna" href="#/activitats">Torna a les activitats</a>
            <div class="fitxa">
                <div>
                    <h1 tabindex="-1">${a.nom}</h1>
                    <p><span class="etiqueta">${a.categoria}</span></p>
                    <p class="descripcio">${a.descripcio ?? 'Aquesta activitat encara no té descripció.'}</p>
                </div>
                <section class="quadre" aria-label="Horari i inscripció">
                    <dl class="dades">
                        <dt>Dia</dt><dd>${DIES[a.dia_setmana]}</dd>
                        <dt>Hora</dt><dd>${hora(a.hora_inici)} (${a.durada_min} min)</dd>
                        <dt>Lloc</dt><dd>${a.installacio}${a.ubicacio && html`<br><span class="ajuda fw-normal">${a.ubicacio}</span>`}</dd>
                        <dt>Preu</dt><dd>${preu(a.preu_mensual)}</dd>
                    </dl>
                    ${places(a)}
                    ${accio}
                </section>
            </div>`,
        munta(arrel) {
            const executa = async (boto, operacio) => {
                boto.disabled = true;
                try {
                    avisa((await operacio()).missatge);
                } catch (error) {
                    avisa(error.message, true);
                }
                mostra();       // torna a llegir les places reals, tant si ha anat bé com si no
            };
            arrel.querySelector('#entra')?.addEventListener('click', () => sessionStorage.setItem('desti', `activitats/${id}`));
            arrel.querySelector('#inscriu')?.addEventListener('click', (e) => executa(e.target, () => api.post(`activitats/${id}/inscripcio`)));
            arrel.querySelector('#baixa')?.addEventListener('click', async (e) => {
                const segur = await confirma({ titol: `Vols donar-te de baixa de ${a.nom}?`, text: 'La teva plaça quedarà lliure per a una altra persona.', accio: 'Dona\'m de baixa' });
                if (segur) executa(e.target, () => api.elimina(`activitats/${id}/inscripcio`));
            });
        },
    };
}
