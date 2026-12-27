// Únic punt de contacte amb el servidor: la capa de presentació crida la de negoci per API REST.

let csrf = '';

export class ErrorApi extends Error {
    constructor(codi, dades) {
        super(dades?.missatge ?? 'No s\'ha pogut completar l\'operació.');
        this.codi = codi;
        this.errors = dades?.errors ?? {};
    }
}

async function crida(metode, ruta, cos, reintent = false) {
    const opcions = { method: metode, headers: { Accept: 'application/json' }, credentials: 'same-origin' };
    if (metode !== 'GET') {
        // InfinityFree no accepta PUT ni DELETE: s'envien com a POST i el servidor en restaura el verb
        opcions.method = 'POST';
        opcions.headers['X-HTTP-Method-Override'] = metode;
        opcions.headers['X-CSRF-Token'] = csrf;
        opcions.headers['Content-Type'] = 'application/json';
        opcions.body = JSON.stringify(cos ?? {});
    }

    let resposta;
    let dades;
    try {
        resposta = await fetch(`api/${ruta}`, opcions);
        dades = await resposta.json();
    } catch {
        throw new ErrorApi(0, { missatge: 'No hi ha connexió amb el servidor. Comprova la xarxa i torna-ho a provar.' });
    }
    if (dades.csrf) csrf = dades.csrf;
    // Un 403 que porta un testimoni nou vol dir que la sessió ha canviat: es reintenta una sola vegada
    if (resposta.status === 403 && dades.csrf && metode !== 'GET' && !reintent) return crida(metode, ruta, cos, true);
    if (resposta.status === 401 && ruta !== 'sessio') window.dispatchEvent(new Event('sessio-caducada'));
    if (!resposta.ok) throw new ErrorApi(resposta.status, dades);
    return dades;
}

export const api = {
    get: (ruta, filtres = {}) => {
        const consulta = new URLSearchParams(Object.entries(filtres).filter(([, v]) => v !== '' && v != null));
        return crida('GET', consulta.size ? `${ruta}?${consulta}` : ruta);
    },
    post: (ruta, cos) => crida('POST', ruta, cos),
    put: (ruta, cos) => crida('PUT', ruta, cos),
    elimina: (ruta) => crida('DELETE', ruta),
};
