
// ============================================
// АРХАНГЕЛ — СМАРТ-ДОГОВОР (Smart Contract Module)
// Универсальный договор подряда для всех типов участников
// Комиссия платформы: 5%
// ============================================

const SmartContract = {
    // Текущая версия договора
    VERSION: '2.0',

    // Комиссия платформы
    COMMISSION_RATE: 0.05,

    // Шаблоны договоров для разных типов участников
    CONTRACT_TEMPLATES: {
        // Юридическое лицо → Юридическое лицо
        LLC_TO_LLC: 'llc_to_llc',
        // Юридическое лицо → ИП
        LLC_TO_IP: 'llc_to_ip',
        // Юридическое лицо → Физлицо (самозанятый)
        LLC_TO_SELF: 'llc_to_self',
        // Юридическое лицо → Физлицо (обычное)
        LLC_TO_INDIVIDUAL: 'llc_to_individual',
        // ИП → ИП
        IP_TO_IP: 'ip_to_ip',
        // ИП → Самозанятый
        IP_TO_SELF: 'ip_to_self',
        // Физлицо → Физлицо
        IND_TO_IND: 'ind_to_ind'
    },

    // ============================================
    // ОПРЕДЕЛЕНИЕ ТИПА ДОГОВОРА
    // ============================================
    detectContractType(customerType, executorType) {
        const map = {
            'Заказчик': { 'Исполнитель': 'LLC_TO_LLC' },
            'ИП_Заказчик': { 'ИП_Исполнитель': 'IP_TO_IP', 'Исполнитель': 'LLC_TO_IP', 'Самозанятый': 'IP_TO_SELF' },
            'Физлицо_Заказчик': { 'Самозанятый': 'LLC_TO_SELF', 'Исполнитель': 'LLC_TO_INDIVIDUAL', 'Физлицо': 'IND_TO_IND' }
        };
        return map[customerType]?.[executorType] || 'LLC_TO_LLC';
    },

    // ============================================
    // ГЕНЕРАЦИЯ ДОГОВОРА
    // ============================================
    generateContract(data) {
        const {
            orderId,
            customer,
            executor,
            order,
            contractDate = new Date().toLocaleDateString('ru-RU')
        } = data;

        const contractType = this.detectContractType(customer.userType, executor.userType);
        const commission = Math.round(order.budget * this.COMMISSION_RATE);
        const netAmount = order.budget - commission;

        // Реквизиты в зависимости от типа
        const customerRequisites = this.formatRequisites(customer);
        const executorRequisites = this.formatRequisites(executor);

        return {
            contractId: `ДОГ-${orderId}-${Date.now()}`,
            version: this.VERSION,
            date: contractDate,
            type: contractType,
            commission: commission,
            netAmount: netAmount,

            // Стороны
            customer: {
                type: customer.userType,
                name: customer.companyName || customer.contactName,
                requisites: customerRequisites
            },
            executor: {
                type: executor.userType,
                name: executor.companyName || executor.contactName,
                requisites: executorRequisites
            },

            // Предмет договора
            subject: {
                title: order.title,
                description: order.description,
                objectType: order.objectType,
                rdSection: order.rdSection,
                region: order.region
            },

            // Финансовые условия
            finance: {
                totalAmount: order.budget,
                commissionRate: '5%',
                commissionAmount: commission,
                executorPayment: netAmount,
                paymentTerms: this.generatePaymentTerms(order.budget, commission)
            },

            // Сроки
            timeline: {
                deadlineDays: order.deadlineDays,
                startDate: contractDate,
                endDate: this.calculateEndDate(order.deadlineDays)
            },

            // Специальные условия для самозанятых
            specialConditions: this.getSpecialConditions(executor.userType),

            // Статус
            status: 'Черновик',
            signatures: {
                customer: null,
                executor: null,
                platform: null
            }
        };
    },

    // ============================================
    // ФОРМАТИРОВАНИЕ РЕКВИЗИТОВ
    // ============================================
    formatRequisites(user) {
        const base = {
            fullName: user.contactName,
            phone: user.phone,
            email: user.email
        };

        switch(user.userType) {
            case 'Юрлицо':
            case 'Заказчик':
                return {
                    ...base,
                    companyName: user.companyName,
                    inn: user.inn,
                    ogrn: user.ogrn || '',
                    kpp: user.kpp || '',
                    legalAddress: user.legalAddress || '',
                    bankAccount: user.bankAccount || '',
                    bankName: user.bankName || '',
                    bik: user.bik || '',
                    corrAccount: user.corrAccount || ''
                };
            case 'ИП':
                return {
                    ...base,
                    companyName: user.companyName,
                    inn: user.inn,
                    ogrnip: user.ogrnip || '',
                    bankAccount: user.bankAccount || '',
                    bankName: user.bankName || '',
                    bik: user.bik || ''
                };
            case 'Самозанятый':
                return {
                    ...base,
                    inn: user.inn,
                    passport: user.passport || '',
                    registrationAddress: user.registrationAddress || '',
                    bankAccount: user.bankAccount || '',
                    bankName: user.bankName || '',
                    taxStatus: 'Налог на профессиональный доход (НПД)',
                    selfEmployedConfirmed: user.selfEmployedConfirmed || false
                };
            case 'Физлицо':
                return {
                    ...base,
                    passport: user.passport || '',
                    registrationAddress: user.registrationAddress || '',
                    bankAccount: user.bankAccount || '',
                    bankName: user.bankName || ''
                };
            default:
                return base;
        }
    },

    // ============================================
    // ГЕНЕРАЦИЯ УСЛОВИЙ ОПЛАТЫ
    // ============================================
    generatePaymentTerms(total, commission) {
        const advance = Math.round(total * 0.3);
        const intermediate = Math.round(total * 0.4);
        const final = total - advance - intermediate;

        return [
            {
                stage: 1,
                name: 'Аванс (30%)',
                amount: advance,
                commission: Math.round(advance * this.COMMISSION_RATE),
                netToExecutor: advance - Math.round(advance * this.COMMISSION_RATE),
                condition: 'В течение 5 рабочих дней с момента подписания договора'
            },
            {
                stage: 2,
                name: 'Промежуточный платёж (40%)',
                amount: intermediate,
                commission: Math.round(intermediate * this.COMMISSION_RATE),
                netToExecutor: intermediate - Math.round(intermediate * this.COMMISSION_RATE),
                condition: 'После согласования промежуточных результатов и подписания акта'
            },
            {
                stage: 3,
                name: 'Финальный платёж (30%)',
                amount: final,
                commission: Math.round(final * this.COMMISSION_RATE),
                netToExecutor: final - Math.round(final * this.COMMISSION_RATE),
                condition: 'После окончательной сдачи работ и подписания акта приёмки'
            }
        ];
    },

    // ============================================
    // СПЕЦИАЛЬНЫЕ УСЛОВИЯ ДЛЯ САМОЗАНЯТЫХ
    // ============================================
    getSpecialConditions(executorType) {
        if (executorType === 'Самозанятый') {
            return [
                'Исполнитель применяет специальный налоговый режим «Налог на профессиональный доход» (НПД) согласно ФЗ № 422-ФЗ от 27.11.2018',
                'Исполнитель обязан на каждую выплату формировать и передавать чек из приложения «Мой налог»',
                'Исполнитель обязан уведомить Заказчика о потере статуса самозанятого в течение 3 рабочих дней',
                'При утрате статуса самозанятого договор может быть расторгнут с оплатой фактически выполненных работ',
                'Исполнитель выполняет работы лично, без привлечения третьих лиц (без письменного согласия Заказчика)',
                'Вознаграждение исполнителя включает компенсацию всех расходов, связанных с выполнением работ'
            ];
        }
        if (executorType === 'Физлицо') {
            return [
                'Исполнитель является физическим лицом, не зарегистрированным в качестве ИП или самозанятого',
                'Заказчик обязан удержать и перечислить НДФЛ 13% с суммы вознаграждения',
                'Заказчик обязан начислить и перечислить страховые взносы в ПФР и ФФОМС',
                'Исполнитель предоставляет Заказчику копию паспорта и СНИЛС для оформления выплат'
            ];
        }
        return [
            'Исполнитель обязан иметь действующее членство в СРО (при необходимости)',
            'Исполнитель несёт ответственность за качество работ согласно СП и ГОСТ'
        ];
    },

    // ============================================
    // РАСЧЁТ ДАТЫ ОКОНЧАНИЯ
    // ============================================
    calculateEndDate(days) {
        const date = new Date();
        date.setDate(date.getDate() + parseInt(days));
        return date.toLocaleDateString('ru-RU');
    },

    // ============================================
    // ПОДПИСАНИЕ ДОГОВОРА (электронное согласие)
    // ============================================
    signContract(contract, party, signatureData) {
        const timestamp = new Date().toISOString();
        const signature = {
            party: party, // 'customer', 'executor', 'platform'
            timestamp: timestamp,
            ip: signatureData.ip || 'unknown',
            userAgent: signatureData.userAgent || 'unknown',
            confirmed: true,
            hash: this.generateSignatureHash(contract, party, timestamp)
        };

        contract.signatures[party] = signature;

        // Проверяем, все ли подписали
        if (contract.signatures.customer && contract.signatures.executor) {
            contract.status = 'Активен';
            contract.activationDate = timestamp;
        }

        return signature;
    },

    // ============================================
    // ГЕНЕРАЦИЯ ХЕША ПОДПИСИ
    // ============================================
    generateSignatureHash(contract, party, timestamp) {
        const data = `${contract.contractId}-${party}-${timestamp}-${contract.version}`;
        let hash = 0;
        for (let i = 0; i < data.length; i++) {
            const char = data.charCodeAt(i);
            hash = ((hash << 5) - hash) + char;
            hash = hash & hash;
        }
        return 'SIG-' + Math.abs(hash).toString(16).toUpperCase().padStart(16, '0');
    },

    // ============================================
    // ВАЛИДАЦИЯ ДОГОВОРА
    // ============================================
    validateContract(contract) {
        const errors = [];

        if (!contract.customer.requisites.inn) errors.push('Отсутствует ИНН Заказчика');
        if (!contract.executor.requisites.inn) errors.push('Отсутствует ИНН Исполнителя');
        if (!contract.subject.title) errors.push('Не указан предмет договора');
        if (contract.finance.totalAmount <= 0) errors.push('Некорректная сумма договора');

        // Проверка самозанятого
        if (contract.executor.type === 'Самозанятый' && !contract.executor.requisites.selfEmployedConfirmed) {
            errors.push('Требуется подтверждение статуса самозанятого');
        }

        return {
            valid: errors.length === 0,
            errors: errors
        };
    },

    // ============================================
    // ГЕНЕРАЦИЯ PDF-ТЕКСТА ДОГОВОРА
    // ============================================
    generateContractText(contract) {
        const c = contract;
        const isSelfEmployed = c.executor.type === 'Самозанятый';
        const isIndividual = c.executor.type === 'Физлицо';

        let text = `
╔══════════════════════════════════════════════════════════════════════════════╗
║                    ДОГОВОР ПОДРЯДА № ${c.contractId}                    ║
║              на выполнение проектных работ (рабочей документации)           ║
╚══════════════════════════════════════════════════════════════════════════════╝

г. ${c.subject.region || '__________'} «${c.date}»

${this.getPartyText(c.customer, 'ЗАКАЗЧИК')}

и

${this.getPartyText(c.executor, 'ИСПОЛНИТЕЛЬ')}

именуемые в дальнейшем «Стороны», заключили настоящий Договор о нижеследующем:

1. ПРЕДМЕТ ДОГОВОРА

1.1. По настоящему Договору Исполнитель обязуется выполнить работы по разработке
проектной и/или рабочей документации (далее — Документация) на объект:
«${c.subject.title}», по адресу: ${c.subject.region}.

1.2. Раздел РД: ${c.subject.rdSection}
1.3. Тип объекта: ${c.subject.objectType}

1.4. Заказчик обязуется принять результат работ и оплатить его.

2. СТОИМОСТЬ РАБОТ И КОМИССИЯ ПЛАТФОРМЫ

2.1. Общая стоимость работ: ${c.finance.totalAmount.toLocaleString('ru-RU')} ₽
2.2. Комиссия платформы АрхАнгел (5%): ${c.finance.commissionAmount.toLocaleString('ru-RU')} ₽
2.3. Сумма к зачислению Исполнителю: ${c.finance.executorPayment.toLocaleString('ru-RU')} ₽

2.4. Этапы оплаты:
`;

        c.finance.paymentTerms.forEach(term => {
            text += `
   Этап ${term.stage}: ${term.name}
   - Сумма: ${term.amount.toLocaleString('ru-RU')} ₽
   - Комиссия платформы: ${term.commission.toLocaleString('ru-RU')} ₽
   - К зачислению исполнителю: ${term.netToExecutor.toLocaleString('ru-RU')} ₽
   - Условие: ${term.condition}
`;
        });

        text += `
3. СРОКИ ВЫПОЛНЕНИЯ РАБОТ

3.1. Начало работ: ${c.timeline.startDate}
3.2. Окончание работ: ${c.timeline.endDate}
3.3. Общий срок: ${c.timeline.deadlineDays} дней

4. ПОРЯДОК СДАЧИ-ПРИЁМКИ

4.1. Исполнитель передаёт Заказчику результат работ в электронном виде (PDF, DWG)
и на бумажном носителе (при необходимости).

4.2. Заказчик в течение 10 рабочих дней рассматривает результат и подписывает
Акт приёмки или направляет мотивированный отказ.

4.3. При отсутствии ответа в установленный срок работы считаются принятыми.

5. ОТВЕТСТВЕННОСТЬ СТОРОН

5.1. За просрочку исполнения — неустойка 0,01% от стоимости невыполненных работ
за каждый день просрочки.

5.2. За просрочку оплаты — неустойка 0,01% от суммы задолженности за каждый день.

6. ПРАВА НА ДОКУМЕНТАЦИЮ

6.1. Исключительные права на Документацию переходят к Заказчику после полной
оплаты и подписания Акта приёмки.

6.2. Исполнитель сохраняет право указывать объект в портфолио.
`;

        if (isSelfEmployed) {
            text += `
7. СПЕЦИАЛЬНЫЕ УСЛОВИЯ ДЛЯ САМОЗАНЯТОГО

7.1. Исполнитель применяет специальный налоговый режим «Налог на профессиональный
доход» (НПД) согласно ФЗ № 422-ФЗ от 27.11.2018.

7.2. Исполнитель обязан на каждую выплату формировать и передавать Заказчику
чек из приложения «Мой налог».

7.3. Исполнитель обязан уведомить Заказчика о потере статуса самозанятого
в течение 3 рабочих дней.

7.4. При утрате статуса самозанятого Заказчик вправе расторгнуть договор
с оплатой фактически выполненных работ.

7.5. Исполнитель выполняет работы лично, без привлечения третьих лиц
(без письменного согласия Заказчика).
`;
        } else if (isIndividual) {
            text += `
7. СПЕЦИАЛЬНЫЕ УСЛОВИЯ ДЛЯ ФИЗИЧЕСКОГО ЛИЦА

7.1. Исполнитель является физическим лицом, не зарегистрированным как ИП
или самозанятый.

7.2. Заказчик удерживает и перечисляет НДФЛ 13% с суммы вознаграждения.

7.3. Заказчик начисляет и перечисляет страховые взносы в ПФР и ФФОМС.

7.4. Исполнитель предоставляет копию паспорта и СНИЛС.
`;
        } else {
            text += `
7. СРО И ЛИЦЕНЗИИ

7.1. Исполнитель обязан иметь действующее членство в СРО (при необходимости
для выполнения работ).

7.2. Исполнитель несёт ответственность за соответствие работ СП и ГОСТ.
`;
        }

        text += `
8. ПОРЯДОК РАЗРЕШЕНИЯ СПОРОВ

8.1. Споры разрешаются путём переговоров. Претензионный порядок обязателен.

8.2. Неурегулированные споры передаются в Арбитражный суд по месту регистрации
Заказчика (для юрлиц) или в суд общей юрисдикции (для физлиц).

9. ЭЛЕКТРОННОЕ ПОДПИСАНИЕ

9.1. Настоящий Договор подписан электронным способом путём нажатия кнопки
«Согласен с условиями» в интерфейсе платформы АрхАнгел.

9.2. Электронное подписание имеет юридическую силу согласно ФЗ № 63-ФЗ
«Об электронной подписи» и признаётся Сторонами равнозначным собственноручной.

9.3. Дата и время подписания, IP-адрес и идентификатор сессии фиксируются
автоматически и являются неотъемлемой частью настоящего Договора.

10. ЗАКЛЮЧИТЕЛЬНЫЕ ПОЛОЖЕНИЯ

10.1. Договор составлен в двух экземплярах (электронных), имеющих равную
юридическую силу, по одному для каждой Стороны.

10.2. Договор вступает в силу с момента подписания обеими Сторонами.

10.3. Комиссия платформы АрхАнгел (5%) удерживается автоматически
из каждого платежа Заказчика.

═══════════════════════════════════════════════════════════════════════════════

ПОДПИСИ СТОРОН:

ЗАКАЗЧИК: _________________________ / ${c.customer.name} /
Дата подписания: ${c.signatures.customer?.timestamp ? new Date(c.signatures.customer.timestamp).toLocaleString('ru-RU') : '_________________'}
Электронная подпись: ${c.signatures.customer?.hash || 'ОЖИДАЕТ ПОДПИСАНИЯ'}

ИСПОЛНИТЕЛЬ: ______________________ / ${c.executor.name} /
Дата подписания: ${c.signatures.executor?.timestamp ? new Date(c.signatures.executor.timestamp).toLocaleString('ru-RU') : '_________________'}
Электронная подпись: ${c.signatures.executor?.hash || 'ОЖИДАЕТ ПОДПИСАНИЯ'}

ПЛАТФОРМА АРХАНГЕЛ (агент):
Дата: ${c.signatures.platform?.timestamp ? new Date(c.signatures.platform.timestamp).toLocaleString('ru-RU') : '_________________'}
Подпись: ${c.signatures.platform?.hash || 'ОЖИДАЕТ ПОДПИСАНИЯ'}

═══════════════════════════════════════════════════════════════════════════════
Документ сформирован автоматически платформой АрхАнгел
Версия: ${c.version} | ID: ${c.contractId}
`;

        return text;
    },

    // ============================================
    // ТЕКСТ СТОРОНЫ ДЛЯ ДОГОВОРА
    // ============================================
    getPartyText(party, role) {
        const r = party.requisites;
        let text = `${role}:
`;

        if (party.type === 'Юрлицо' || party.type === 'Заказчик') {
            text += `${r.companyName}
`;
            text += `ИНН: ${r.inn}, ОГРН: ${r.ogrn || '—'}
`;
            text += `Юр. адрес: ${r.legalAddress || '—'}
`;
            text += `Р/с: ${r.bankAccount || '—'}, Банк: ${r.bankName || '—'}
`;
            text += `БИК: ${r.bik || '—'}, К/с: ${r.corrAccount || '—'}
`;
        } else if (party.type === 'ИП') {
            text += `${r.companyName} (ИП)
`;
            text += `ИНН: ${r.inn}, ОГРНИП: ${r.ogrnip || '—'}
`;
            text += `Р/с: ${r.bankAccount || '—'}, Банк: ${r.bankName || '—'}
`;
        } else if (party.type === 'Самозанятый') {
            text += `${r.fullName} (самозанятый)
`;
            text += `ИНН: ${r.inn}
`;
            text += `Адрес регистрации: ${r.registrationAddress || '—'}
`;
            text += `Налоговый режим: ${r.taxStatus}
`;
            text += `Р/с: ${r.bankAccount || '—'}, Банк: ${r.bankName || '—'}
`;
        } else {
            text += `${r.fullName} (физическое лицо)
`;
            text += `Паспорт: ${r.passport || '—'}
`;
            text += `Адрес регистрации: ${r.registrationAddress || '—'}
`;
            text += `Р/с: ${r.bankAccount || '—'}, Банк: ${r.bankName || '—'}
`;
        }

        text += `Тел.: ${r.phone}, Email: ${r.email}
`;
        return text;
    }
};

// Экспорт для использования
if (typeof module !== 'undefined') module.exports = SmartContract;
