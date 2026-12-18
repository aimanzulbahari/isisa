/**
 * Had semakan mengikut tarikh rekod (Sisa Makanan): had yang diubah di "Senarai Rujukan" hanya
 * untuk rekod bertarikh hari ia diubah dan seterusnya.
 * periods = [[tarikh mula, nilai], ...], lama ke baharu (FwReferenceSampleData::periods()).
 */
export const limitOn = (periods, date) => periods.reduce((value, [from, limit]) => (!date || from <= date ? limit : value), 0);
