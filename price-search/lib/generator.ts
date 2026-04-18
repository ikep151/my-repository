export interface ScouterResult {
  combatPower: number;
  class: string;
  skill: string;
  rarity: string;
  rarityColor: string;
}

const CLASSES = [
  'ネットランナー (Netrunner)',
  'ストリート・サムライ (Street Samurai)',
  'コーポ・エリート (Corpo Elite)',
  'ノーマッド (Nomad)',
  'ソロ (Solo)',
  'エッジランナー (Edgerunner)',
  'リパードク (Ripperdoc)',
  'サイバーパンク (Cyberpunk)',
  'ジャンク屋 (Scavenger)',
  'データ・クーリエ (Data Courier)'
];

const SKILLS = [
  'サンデヴィスタン (Sandevistan)',
  'クイックハック (Quickhack)',
  '光学迷彩 (Optical Camo)',
  'モノワイヤー (Monowire)',
  'EMPバースト (EMP Burst)',
  'オーバークロック (Overclock)',
  'ニューラルブリーチ (Neural Breach)',
  'カタナ・スラッシュ (Katana Slash)',
  'サイバーアーム粉砕 (Cyber-arm Crush)',
  'ステルス・キル (Stealth Kill)'
];

const RARITIES = [
  { rank: 'SSS', color: '#FF00FF', weight: 1 },  // Neon Magenta
  { rank: 'SS', color: '#00FFFF', weight: 5 },   // Cyan
  { rank: 'S', color: '#FFD700', weight: 10 },   // Gold
  { rank: 'A', color: '#FF4500', weight: 20 },   // Orange Red
  { rank: 'B', color: '#32CD32', weight: 30 },   // Lime Green
  { rank: 'C', color: '#1E90FF', weight: 40 },   // Dodger Blue
  { rank: 'D', color: '#808080', weight: 50 }    // Gray
];

const getRandomElement = (array: any[]) => array[Math.floor(Math.random() * array.length)];

const getRandomRarity = () => {
  const totalWeight = RARITIES.reduce((sum, r) => sum + r.weight, 0);
  let random = Math.floor(Math.random() * totalWeight);
  for (const rarity of RARITIES) {
    if (random < rarity.weight) return rarity;
    random -= rarity.weight;
  }
  return RARITIES[RARITIES.length - 1];
};

const getCombatPowerByRarity = (rank: string) => {
  switch (rank) {
    case 'SSS': return Math.floor(Math.random() * 900000) + 100000;     // 100k - 1M
    case 'SS': return Math.floor(Math.random() * 50000) + 50000;        // 50k - 100k
    case 'S': return Math.floor(Math.random() * 20000) + 30000;         // 30k - 50k
    case 'A': return Math.floor(Math.random() * 10000) + 20000;         // 20k - 30k
    case 'B': return Math.floor(Math.random() * 10000) + 10000;         // 10k - 20k
    case 'C': return Math.floor(Math.random() * 5000) + 5000;           // 5k - 10k
    default: return Math.floor(Math.random() * 4995) + 5;               // 5 - 5k
  }
};

export const generateScouterResult = (): ScouterResult => {
  const rarityObj = getRandomRarity();
  
  return {
    combatPower: getCombatPowerByRarity(rarityObj.rank),
    class: getRandomElement(CLASSES),
    skill: getRandomElement(SKILLS),
    rarity: rarityObj.rank,
    rarityColor: rarityObj.color
  };
};
