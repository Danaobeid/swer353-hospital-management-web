
function createMedicalIllustration(specialty) {

    const illustrations = {

        // Anatomical heart
        cardiology: `
            <path d="M47 30 C35 12 12 24 14 48
                     C16 72 40 94 65 110
                     C89 86 108 58 101 39
                     C96 22 77 20 65 34 Z"/>
            <path d="M47 30 L43 12 L55 8 L62 31"/>
            <path d="M65 34 C60 10 82 2 89 18 L83 33"/>
            <path d="M47 30 C42 49 65 57 65 110"/>
            <path d="M65 48 C81 48 90 60 92 73"/>
            <path d="M54 62 L37 73 L29 88"/>
            <path d="M63 80 L80 87"/>
            <path d="M22 49 L38 45 L45 57"/>
            <path d="M8 65 H29 L36 54 L44 79
                     L54 39 L65 65 H112"
                  stroke="#ffb58a" stroke-width="2"/>
        `,

        // Skin layers
        dermatology: `
            <path d="M10 40 Q20 30 30 40
                     T50 40 T70 40 T90 40 T110 40"/>
            <path d="M10 40 V105 H110 V40"/>
            <path d="M10 53 Q25 45 40 53
                     T70 53 T100 53 L110 53"/>
            <path d="M10 80 Q25 72 40 80
                     T70 80 T100 80 L110 80"/>
            <path d="M48 78 Q36 58 48 35 L60 8"/>
            <path d="M48 78 Q60 88 64 73 L55 40"/>
            <ellipse cx="34" cy="65" rx="9" ry="6"/>
            <path d="M43 65 L49 57"/>
            <path d="M78 40 V68 Q60 82 78 90
                     Q96 82 78 75"/>
            <circle cx="25" cy="93" r="7"/>
            <circle cx="42" cy="94" r="6"/>
            <circle cx="62" cy="96" r="6"/>
            <circle cx="94" cy="94" r="8"/>
            <path d="M10 53 H110"
                  stroke="#ffb58a"/>
        `,

        // Mother and child
        pediatrics: `
            <circle cx="52" cy="25" r="17"/>
            <path d="M36 20 Q38 0 58 8 Q76 12 69 34"/>
            <path d="M39 43 Q17 52 20 82 L30 110"/>
            <path d="M63 43 Q88 49 92 80 L84 110"/>
            <circle cx="72" cy="60" r="12"/>
            <path d="M60 72 Q43 78 49 94
                     Q63 111 85 92 Q92 80 82 72"/>
            <path d="M29 61 Q29 89 60 94"/>
            <path d="M92 68 Q85 98 57 102"/>
            <path d="M48 51 C39 41 28 55 48 68
                     C68 55 57 41 48 51 Z"
                  stroke="#ffb58a"/>
        `,

        // Human brain
        neurology: `
            <path d="M60 17 C45 2 24 12 23 29
                     C6 30 4 52 16 63
                     C4 81 19 98 35 96
                     C41 114 60 111 60 96 Z"/>
            <path d="M60 17 C75 2 96 12 97 29
                     C114 30 116 52 104 63
                     C116 81 101 98 85 96
                     C79 114 60 111 60 96 Z"/>
            <path d="M23 29 Q42 23 40 42
                     Q20 40 25 58"/>
            <path d="M16 63 Q38 52 44 71
                     Q30 77 35 96"/>
            <path d="M40 15 Q50 30 60 32"/>
            <path d="M97 29 Q78 23 80 42
                     Q100 40 95 58"/>
            <path d="M104 63 Q82 52 76 71
                     Q90 77 85 96"/>
            <path d="M80 15 Q70 30 60 32"/>
            <path d="M44 71 L60 57 L80 42"
                  stroke="#ffb58a"/>
            <circle cx="44" cy="71" r="3"/>
            <circle cx="60" cy="57" r="3"/>
            <circle cx="80" cy="42" r="3"/>
        `,

        // Knee joint
        orthopedics: `
            <path d="M40 5 L43 35
                     Q20 51 30 67
                     Q43 78 59 62
                     Q75 78 89 67
                     Q99 51 77 35 L80 5"/>
            <path d="M31 76 Q45 70 59 77
                     Q75 70 89 76
                     L76 94 L74 115
                     H45 L43 94 Z"/>
            <path d="M31 71 Q45 78 59 68
                     Q75 78 89 71"
                  stroke="#ffb58a" stroke-width="3"/>
            <ellipse cx="60" cy="56" rx="13" ry="19"/>
            <path d="M49 5 L51 31"/>
            <path d="M70 5 L68 31"/>
            <path d="M52 95 L54 115"/>
            <path d="M66 95 L64 115"/>
            <path d="M90 81 L96 115"/>
        `,

        // Stethoscope
        'general medicine': `
            <path d="M24 12 V40
                     C24 76 76 76 76 40 V12"/>
            <path d="M24 12 H36"/>
            <path d="M76 12 H64"/>
            <rect x="32" y="7" width="10"
                  height="10" rx="4"/>
            <rect x="58" y="7" width="10"
                  height="10" rx="4"/>
            <path d="M50 67 V87
                     C50 116 100 116 100 87 V70"/>
            <circle cx="100" cy="60" r="12"/>
            <circle cx="100" cy="60" r="6"
                    stroke="#ffb58a"/>
            <path d="M18 88 H28 V78 H38 V88
                     H48 V98 H38 V108 H28
                     V98 H18 Z"
                  stroke="#ffb58a"/>
        `
    };

    const key = String(specialty || '')
        .trim()
        .toLowerCase();

    const artwork = illustrations[key]
        || illustrations['general medicine'];

    const element = document.createElement('div');

    element.className = 'medical-art';

    element.setAttribute('aria-hidden', 'true');

    element.innerHTML = `
        <svg viewBox="0 0 120 120"
             xmlns="http://www.w3.org/2000/svg">
            ${artwork}
        </svg>
    `;

    return element;
}


// Animated DNA Double Helix

function createDNAHelix() {

    const helix = document.getElementById('dnaHelix');

    if (!helix) return;

    helix.replaceChildren();

    const numberOfRungs = 20;

    for (let i = 0; i < numberOfRungs; i++) {

        const rung = document.createElement('div');

        rung.className = 'dna-rung';

        rung.style.top = (i * 11) + 'px';

        rung.style.animationDelay =
            (-i * 0.25) + 's';

        const connection =
            document.createElement('span');

        rung.appendChild(connection);

        helix.appendChild(rung);
    }
}

document.addEventListener(
    'DOMContentLoaded',
    createDNAHelix
);
