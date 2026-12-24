// BLUE ZONE Centralized Products Data Repository

if (!Array.isArray(window.BLUEZONE_PRODUCTS) || window.BLUEZONE_PRODUCTS.length === 0) {
window.BLUEZONE_PRODUCTS = [
  {
    id: "blue-mind",
    name: "BLUE MIND",
    tagline: "Daily Cognitive & Nootropic Support",
    category: "COGNITIVE",
    price: 68.00,
    rating: 4.9,
    reviewsCount: 142,
    image: "/assets/products/blue-mind.webp",
    description: "A precision-engineered cognitive complex designed to optimize memory, heighten focus, and defend neural integrity against age-related stress.",
    shortDesc: "Comprehensive Nootropic & Cellular Brain Health Matrix.",
    isFlagship: true,
    ingredients: {
      cognitive: [
        { name: "Ginkgo Biloba", dose: "120 mg" },
        { name: "Phosphatidylserine", dose: "100 mg" },
        { name: "Phosphatidylcholine", dose: "150 mg" },
        { name: "Co-Q10 (Ubiquinol)", dose: "100 mg" },
        { name: "L-Glutathione", dose: "50 mg" }
      ],
      minerals: [
        { name: "Selenium", dose: "55 mcg" },
        { name: "Zinc (Picolinate)", dose: "15 mg" },
        { name: "Iodine (Kelp)", dose: "150 mcg" },
        { name: "Iron (Bisglycinate)", dose: "9 mg" },
        { name: "Copper (Gluconate)", dose: "0.9 mg" }
      ],
      vitamins: [
        { name: "B-Complex Vitamins (B1, B3, B6, B12)", dose: "Full Spectrum" },
        { name: "Vitamin D3", dose: "1000 IU" },
        { name: "Vitamin C (L-Ascorbate)", dose: "250 mg" },
        { name: "Vitamin E (d-Alpha)", dose: "30 IU" },
        { name: "Folic Acid (L-Methylfolate)", dose: "400 mcg" }
      ]
    },
    functionalAreas: [
      { name: "Memory Enhancement", desc: "Supports synaptic plasticity and long-term recall neural pathways." },
      { name: "Focus & Executive Function", desc: "Sustained mental clarity without overstimulation or jittery crashes." },
      { name: "Cellular Antioxidant Defense", desc: "Neutralizes reactive oxygen species in high-energy neuronal mitochondria." },
      { name: "Energy Metabolism", desc: "Optimizes cerebral glucose uptake and cellular ATP synthesis." },
      { name: "Complete Daily Foundation", desc: "Serves as an all-in-one daily cognitive baseline for lifelong brain vitality." }
    ],
    science: "Formulated using bio-identical phospholipid carriers and standardized botanical extract ratios tested in human clinical trials across European longevity cohorts.",
    usage: "Take 2 capsules daily in the morning with a glass of water, preferably alongside healthy fats."
  },
  {
    id: "blue-energy",
    name: "BLUE ENERGY",
    tagline: "Mitochondrial Vitality & Cellular ATP Complex",
    category: "ENERGY",
    price: 58.00,
    rating: 4.8,
    reviewsCount: 98,
    image: "/assets/products/blue-energy.webp",
    description: "Reinvigorate cellular stamina at the root mitochondrial level. BLUE ENERGY unleashes steady, natural endurance without synthetic caffeine.",
    shortDesc: "Cellular Mitochondria & Clean Endurance Formula.",
    isFlagship: false,
    ingredients: {
      cognitive: [
        { name: "Acetyl L-Carnitine", dose: "500 mg" },
        { name: "PQQ (Pyrroloquinoline)", dose: "20 mg" },
        { name: "Co-Q10", dose: "100 mg" }
      ],
      minerals: [
        { name: "Magnesium Malate", dose: "200 mg" },
        { name: "Chromium Picolinate", dose: "120 mcg" }
      ],
      vitamins: [
        { name: "Vitamin B12 (Methylcobalamin)", dose: "500 mcg" },
        { name: "Riboflavin (B2)", dose: "25 mg" }
      ]
    },
    functionalAreas: [
      { name: "Mitochondrial Biogenesis", desc: "Stimulates creation of fresh cellular powerhouses." },
      { name: "Endurance & Stamina", desc: "Supports physical resilience throughout demanding days." },
      { name: "Metabolic Balance", desc: "Maintains optimal carbohydrate conversion into energy." }
    ],
    science: "Directly targets cellular coenzymes responsible for Krebs cycle efficiency.",
    usage: "Take 2 capsules with breakfast every morning."
  },
  {
    id: "blue-immunity",
    name: "BLUE IMMUNITY",
    tagline: "Cellular Shield & Immune Resilience Matrix",
    category: "IMMUNITY",
    price: 54.00,
    rating: 4.9,
    reviewsCount: 115,
    image: "/assets/products/blue-immunity.webp",
    description: "Comprehensive cellular defense formula combining elderberry extracts, medicinal beta-glucans, zinc, and high-potency D3.",
    shortDesc: "Year-Round Immune Resilience & Cellular Defense.",
    isFlagship: false,
    ingredients: {
      cognitive: [
        { name: "Reishi & Shiitake Beta-Glucans", dose: "300 mg" },
        { name: "Elderberry Extract (10:1)", dose: "200 mg" }
      ],
      minerals: [
        { name: "Zinc Glycinate", dose: "25 mg" },
        { name: "Selenium", dose: "70 mcg" }
      ],
      vitamins: [
        { name: "Vitamin D3", dose: "2000 IU" },
        { name: "Vitamin C (Liposomal)", dose: "500 mg" }
      ]
    },
    functionalAreas: [
      { name: "Innate Immune Response", desc: "Activates natural killer cells and macrophage defense." },
      { name: "Antioxidant Protection", desc: "Shields delicate cell membranes from oxidative stress." },
      { name: "Respiratory Wellness", desc: "Maintains mucosal barrier integrity across seasons." }
    ],
    science: "Standardized active polysaccharide profiles ensure consistent daily immune readiness.",
    usage: "Take 1-2 capsules daily with food."
  },
  {
    id: "blue-flex",
    name: "BLUE FLEX",
    tagline: "Joint Mobility & Bone Density Matrix",
    category: "WELLNESS",
    price: 52.00,
    rating: 4.7,
    reviewsCount: 84,
    image: "/assets/products/blue-flex.webp",
    description: "Support fluid joint movement, cartilage elasticity, and bone mineralization inspired by active centenarian lifestyle habits.",
    shortDesc: "Joint Flexibility & Structural Support.",
    isFlagship: false,
    ingredients: {
      cognitive: [
        { name: "Curcumin Phytosome (Meriva)", dose: "250 mg" },
        { name: "Boswellia Serrata Extract", dose: "150 mg" }
      ],
      minerals: [
        { name: "Calcium Citrate", dose: "300 mg" },
        { name: "Magnesium Glycinate", dose: "150 mg" },
        { name: "Boron", dose: "3 mg" }
      ],
      vitamins: [
        { name: "Vitamin K2 (MK-7)", dose: "100 mcg" },
        { name: "Vitamin D3", dose: "1000 IU" }
      ]
    },
    functionalAreas: [
      { name: "Cartilage Protection", desc: "Preserves joint cushioning and smooth articular movement." },
      { name: "Inflammatory Balance", desc: "Soothes post-activity stiffness naturally." },
      { name: "Bone Mineralization", desc: "Directs calcium specifically into bone matrix rather than soft tissue." }
    ],
    science: "Features patented curcumin phytosome technology for 29x enhanced absorption.",
    usage: "Take 2 capsules daily with meals."
  },
  {
    id: "blue-gut",
    name: "BLUE GUT",
    tagline: "Advanced Synbiotic Microbiome Balance",
    category: "WELLNESS",
    price: 62.00,
    rating: 4.8,
    reviewsCount: 106,
    image: "/assets/products/blue-gut.webp",
    description: "Triple-action prebiotic, spore-forming probiotic, and postbiotic matrix designed to restore gut lining and gut-brain axis harmony.",
    shortDesc: "Microbiome Balance & Gut-Brain Axis Support.",
    isFlagship: false,
    ingredients: {
      cognitive: [
        { name: "Spores Probiotic Blend (50 Billion CFU)", dose: "5 Strains" },
        { name: "Organic Acacia Fibre Prebiotic", dose: "500 mg" },
        { name: "Tributyrin Postbiotic", dose: "150 mg" }
      ],
      minerals: [
        { name: "Zinc Carnosine", dose: "16 mg" }
      ],
      vitamins: [
        { name: "Vitamin B6 (P5P)", dose: "10 mg" }
      ]
    },
    functionalAreas: [
      { name: "Microbiome Diversity", desc: "Fosters beneficial bacterial phyla found in Blue Zone diets." },
      { name: "Gut Barrier Strength", desc: "Protects tight junction proteins for healthy digestion." },
      { name: "Gut-Brain Communication", desc: "Supports neurotransmitter production originating in the gut." }
    ],
    science: "Uses acid-resistant delayed-release capsules to ensure live delivery straight to the colon.",
    usage: "Take 1 capsule on an empty stomach 30 minutes before your first meal."
  },
  {
    id: "blue-rest",
    name: "BLUE REST",
    tagline: "Circadian Alignment & Restorative Sleep",
    category: "WELLNESS",
    price: 48.00,
    rating: 4.9,
    reviewsCount: 130,
    image: "/assets/products/blue-rest.webp",
    description: "Restores natural circadian rhythm, calms nighttime neurological chatter, and promotes deep REM sleep cycles without morning grogginess.",
    shortDesc: "Deep Sleep & Nighttime Neurological Recovery.",
    isFlagship: false,
    ingredients: {
      cognitive: [
        { name: "L-Theanine", dose: "200 mg" },
        { name: "Apigenin (Chamomile Extract)", dose: "50 mg" },
        { name: "Magnesium L-Threonate", dose: "144 mg" },
        { name: "Tart Cherry (Natural Melatonin)", dose: "100 mg" }
      ],
      minerals: [
        { name: "Magnesium Glycinate", dose: "100 mg" }
      ],
      vitamins: [
        { name: "Vitamin B6", dose: "5 mg" }
      ]
    },
    functionalAreas: [
      { name: "Sleep Latency", desc: "Shortens time required to fall into calm, peaceful slumber." },
      { name: "Deep Sleep Quality", desc: "Extends restorative slow-wave sleep duration." },
      { name: "Morning Refreshment", desc: "Awaken energized with clear mental cognition." }
    ],
    science: "Botanical neurotransmitter modulation avoiding synthetic hormone dependence.",
    usage: "Take 2 capsules 30-45 minutes before bedtime."
  }
];
}
