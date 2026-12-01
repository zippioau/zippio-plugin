export const declination = (n: number, form1: string, form2: string, form5: string): string => {
  const absN = Math.abs(Math.trunc(Number(n) || 0));
  const n100 = absN % 100;
  const n1 = n100 % 10;
  if (n100 > 10 && n100 < 20) return form5;
  if (n1 > 1 && n1 < 5) return form2;
  if (n1 === 1) return form1;
  return form5;
};

export const dictToItems = (dict: Record<string, string>) => {
  return [...Object.entries(dict).map(([value, label]) => ({ value, label }))];
};
