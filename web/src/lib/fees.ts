/** Barème du Tome II 7.3 : dossier et bail partagés par moitié, réservation 3 % et 7 %. */
export const FEES = {
  application: { total: 2000, seeker: 1000, owner: 1000 },
  lease: { total: 5000, seeker: 2500, owner: 2500 },
  booking: { total: 10, seeker: 3, owner: 7 },
} as const;
