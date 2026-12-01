const translations: Record<string, string> = {};

const t = (key: string) => translations[key] || key;

export default t;
