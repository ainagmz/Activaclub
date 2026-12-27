// Àrea personal: les meves activitats i el perfil.
import { api } from '../api.js';
import { html } from '../html.js';
import { estat } from '../estat.js';
import { mostra } from '../app.js';
import { avisa, buit, camp, confirma, data, DIES, enEnviar, hora, preu } from '../ui.js';
import { campsPersonals } from './sessio.js';

export async function vistaMeves() {
    const { activitats } = await api.get('inscripcions/meves');
    const total = activitats.reduce((suma, a) => suma + Number(a.preu_mensual), 0);
    return {
        titol: 'Les meves activitats',
        cos: activitats.length === 0
            ? buit('Encara no t\'has inscrit a cap activitat.', html`<a class="btn btn-pista" href="#/activitats">Mira les activitats</a>`)
            : html`
                <p class="intro">Quota mensual de les teves activitats: <strong>${preu(total)}</strong></p>
                <table class="table taula-mobil">
                    <thead><tr><th scope="col">Activitat</th><th scope="col">Horari</th><th scope="col">Lloc</th><th scope="col">Inscripció</th><th scope="col"><span class="visually-hidden">Accions</span></th></tr></thead>
                    <tbody>${activitats.map((a) => html`<tr>
                        <th scope="row"><a href="#/activitats/${a.id_activitat}">${a.nom}</a></th>
                        <td data-camp="Horari">${DIES[a.dia_setmana]}, ${hora(a.hora_inici)}</td>
                        <td data-camp="Lloc">${a.installacio}</td>
                        <td data-camp="Inscripció">${data(a.data_inscripcio)}</td>
                        <td><div class="accions"><button class="btn btn-perill btn-petit" type="button" data-baixa="${a.id_activitat}" data-nom="${a.nom}" aria-label="Dona't de baixa de ${a.nom}">Dona't de baixa</button></div></td>
                    </tr>`)}</tbody>
                </table>`,
        munta(arrel) {
            arrel.querySelectorAll('[data-baixa]').forEach((boto) => boto.addEventListener('click', async () => {
                const segur = await confirma({ titol: `Vols donar-te de baixa de ${boto.dataset.nom}?`, text: 'La teva plaça quedarà lliure per a una altra persona.', accio: 'Dona\'m de baixa' });
                if (!segur) return;
                try {
                    avisa((await api.elimina(`activitats/${boto.dataset.baixa}/inscripcio`)).missatge);
                } catch (error) {
                    avisa(error.message, true);
                }
                mostra();
            }));
        },
    };
}

export async function vistaPerfil() {
    return {
        titol: 'El meu perfil',
        cos: html`
            <form class="formulari mt-3" id="perfil">
                <div class="row">${campsPersonals(estat.usuari)}</div>
                <div class="accions"><button class="btn btn-pista" type="submit">Desa els canvis</button></div>
            </form>
            <section class="seccio">
                <h2>Canvia la contrasenya</h2>
                <form class="formulari formulari-estret" id="contrasenya">
                    <div class="row">
                        ${camp({ nom: 'actual', etiqueta: 'Contrasenya actual', tipus: 'password', required: true, autocomplete: 'current-password' })}
                        ${camp({ nom: 'nova', etiqueta: 'Contrasenya nova', tipus: 'password', required: true, minlength: 8, maxlength: 72, autocomplete: 'new-password', ajuda: 'Mínim 8 caràcters.' })}
                    </div>
                    <div class="accions"><button class="btn btn-secundari" type="submit">Canvia la contrasenya</button></div>
                </form>
            </section>`,
        munta(arrel) {
            enEnviar(arrel.querySelector('#perfil'), async (dades) => {
                const { usuari, missatge } = await api.put('perfil', dades);
                estat.usuari = usuari;
                await mostra();
                avisa(missatge);
            });
            const formulari = arrel.querySelector('#contrasenya');
            enEnviar(formulari, async (dades) => {
                avisa((await api.put('perfil/contrasenya', dades)).missatge);
                formulari.reset();
            });
        },
    };
}
