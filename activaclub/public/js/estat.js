// Estat compartit de l'aplicació: qui té la sessió iniciada.
export const estat = { usuari: null };
export const esAdmin = () => estat.usuari?.rol === 'admin';
