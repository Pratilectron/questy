export const QUESTION_TYPES = [
    {
        value: 'texte_court',
        label: 'Texte court',
        icon: 'text',
        description: 'Une réponse libre sur une seule ligne : nom, ville, référence…',
        keywords: 'texte court ligne libre reponse',
    },
    {
        value: 'texte_long',
        label: 'Texte long',
        icon: 'document',
        description: 'Un paragraphe pour les commentaires et les précisions.',
        keywords: 'texte long paragraphe commentaire zone',
    },
    {
        value: 'email',
        label: 'E-mail',
        icon: 'mail',
        description: 'Une adresse e-mail vérifiée avant l’envoi.',
        keywords: 'email mail adresse contact',
    },
    {
        value: 'nombre',
        label: 'Nombre',
        icon: 'hash',
        description: 'Une valeur numérique saisie au clavier.',
        keywords: 'nombre chiffre numerique quantite',
    },
    {
        value: 'date',
        label: 'Date',
        icon: 'calendar',
        description: 'Une date choisie dans un calendrier.',
        keywords: 'date calendrier jour',
    },
    {
        value: 'choix_unique',
        label: 'Choix unique',
        icon: 'radio',
        description: 'Une liste d’options dont une seule peut être choisie.',
        keywords: 'choix unique radio liste option',
    },
    {
        value: 'choix_multiple',
        label: 'Choix multiple',
        icon: 'grid',
        description: 'Une liste d’options avec plusieurs réponses possibles.',
        keywords: 'choix multiple cases cocher liste options',
    },
    {
        value: 'oui_non',
        label: 'Oui / Non',
        icon: 'toggle',
        description: 'Deux boutons exclusifs pour une question fermée.',
        keywords: 'oui non booleen ferme',
    },
    {
        value: 'echelle',
        label: 'Échelle',
        icon: 'sliders',
        description: 'Une note chiffrée avec des libellés aux extrémités.',
        keywords: 'echelle note notation satisfaire crans',
    },
];

export function typeMeta(value) {
    return (
        QUESTION_TYPES.find((type) => type.value === value) || {
            value,
            label: value || 'Question',
            icon: 'document',
            description: '',
            keywords: '',
        }
    );
}

export function typeLabel(value) {
    return typeMeta(value).label;
}

export function isChoiceType(value) {
    return value === 'choix_unique' || value === 'choix_multiple';
}

export function uid(prefix) {
    return `${prefix}_${Math.random().toString(16).slice(2, 10)}`;
}

export function createQuestion(type) {
    const question = {
        id: uid('q'),
        type,
        label: 'Nouvelle question',
        help: '',
        required: false,
        theme: '',
    };
    if (isChoiceType(type)) {
        question.options = [
            { id: uid('opt'), label: 'Option 1' },
            { id: uid('opt'), label: 'Option 2' },
        ];
    }
    if (type === 'echelle') {
        question.scale = { min: 1, max: 5, minLabel: 'Faible', maxLabel: 'Élevé' };
    }
    return question;
}

export function scaleSteps(question) {
    const min = Number(question?.scale?.min ?? 1);
    const max = Number(question?.scale?.max ?? 5);
    const start = Number.isFinite(min) ? min : 1;
    const end = Number.isFinite(max) && max > start ? max : start + 1;
    const steps = [];
    for (let value = start; value <= end && steps.length < 12; value += 1) steps.push(value);
    return steps;
}

export function logicValues(question) {
    if (!question) return [];
    if (question.type === 'oui_non') {
        return [
            { value: 'oui', label: 'Oui' },
            { value: 'non', label: 'Non' },
        ];
    }
    if (isChoiceType(question.type)) {
        return (question.options || [])
            .filter((option) => option && option.id)
            .map((option, index) => ({
                value: String(option.id),
                label: option.label || `Option ${index + 1}`,
            }));
    }
    if (question.type === 'echelle') {
        return scaleSteps(question).map((value) => ({ value: String(value), label: String(value) }));
    }
    return [];
}

export function logicValueLabel(question, value) {
    if (value === undefined || value === null || value === '') return 'aucune valeur';
    const known = (question ? (logicValues(question) || []) : []).find((entry) => entry.value === String(value));
    return `« ${known ? known.label : value} »`;
}

export function logicSentence(question, questions) {
    const logic = question?.logic;
    if (!logic || !logic.whenQuestionId) return 'Toujours visible, sans condition.';
    const source = (questions || []).find((item) => item.id === logic.whenQuestionId);
    const action = logic.action === 'hide' ? 'Masquer' : 'Afficher';
    const sourceLabel = source?.label ? `« ${source.label} »` : 'une question supprimée';
    return `${action} cette question si ${sourceLabel} vaut ${logicValueLabel(source, logic.whenEquals)}.`;
}

export function isQuestionVisible(question, answers) {
    const logic = question?.logic;
    if (!logic || !logic.whenQuestionId) return true;
    const source = answers?.[logic.whenQuestionId];
    let matched = false;
    const equals = (expected) => {
        if (Array.isArray(source)) return source.includes(expected);
        if (source === undefined || source === null) return String(expected) === '' ? false : String(source) === String(expected);
        return String(source) === String(expected);
    };
    if (logic.whenEquals !== undefined && logic.whenEquals !== '') {
        matched = equals(logic.whenEquals);
    } else if (Array.isArray(logic.whenIn)) {
        matched = logic.whenIn.some((expected) => equals(expected));
    }
    return logic.action === 'hide' ? !matched : matched;
}
