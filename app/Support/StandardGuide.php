<?php

namespace App\Support;

use App\Models\IsoStandard;

/**
 * Plain-language guide content for each ISO standard page: who needs it and common questions.
 * Keyed by the standard's slug; unknown standards get a general guide.
 */
final class StandardGuide
{
    /**
     * @return array{audience: list<string>, faqs: list<array{0: string, 1: string}>}
     */
    public static function for(IsoStandard $standard): array
    {
        $code = $standard->shortCode();
        $guide = self::guides()[$standard->slug] ?? [
            'audience' => ['Manufacturers and exporters', 'Schools and colleges', 'Hospitals and clinics', 'IT companies', 'Consultancies', 'Construction companies'],
            'faqs' => [],
        ];

        $guide['faqs'][] = [
            "How much does {$code} certification cost in Nepal?",
            'The fee depends on the number of employees, sites and how complex your work is. You get a fixed quotation in writing before anything starts, with no hidden charges for the certification audit.',
        ];
        $guide['faqs'][] = [
            "How long is a {$code} certificate valid?",
            'Three years. A short surveillance audit takes place every year to keep the certificate active, followed by a recertification audit in the third year.',
        ];

        return $guide;
    }

    /**
     * @return array<string, array{audience: list<string>, faqs: list<array{0: string, 1: string}>}>
     */
    private static function guides(): array
    {
        return [
            'iso-21001' => [
                'audience' => ['Private and community schools', 'Montessori and pre-primary schools', 'Plus two and higher secondary colleges', 'Campuses and universities', 'Technical and vocational institutes', 'Training and coaching centres'],
                'faqs' => [
                    ['What is ISO 21001?', 'ISO 21001:2018 is the international standard for managing educational organisations. It helps a school or college plan teaching, listen to learners and parents, support every learner’s needs and keep improving year after year.'],
                    ['What is the difference between ISO 21001 and ISO 9001?', 'Both share the same structure. ISO 9001 is written for any organisation, while ISO 21001 is written for education: it adds requirements on learners, curriculum, assessment, teaching staff and learners with special needs. Many schools in Nepal choose ISO 21001 for exactly that reason.'],
                    ['Can a small school or Montessori get ISO 21001 certified?', 'Yes. ISO 21001 works for any size and any curriculum, from a Montessori with a few teachers to a large campus. The audit is planned around the size of your institution, so smaller schools have a shorter audit.'],
                    ['How does ISO 21001 help with parents and admissions?', 'It shows parents that the school follows an internationally recognised system for teaching, safety and communication, which builds trust and helps the school stand out during admissions.'],
                ],
            ],
            'iso-9001' => [
                'audience' => ['Manufacturers and exporters', 'Schools, colleges and training institutes', 'Hospitals, clinics and labs', 'IT and software companies', 'Construction companies bidding for tenders', 'Consultancies and service firms'],
                'faqs' => [
                    ['Is ISO 9001 certification mandatory in Nepal?', 'No, it is voluntary. But many government tenders, banks, INGOs and export buyers ask for it, so it often decides who wins the contract.'],
                    ['How long does ISO 9001 certification take in Nepal?', 'Most small and medium organisations are certified within two to three months, depending on how organised their processes already are.'],
                    ['What documents do we need for ISO 9001?', 'A quality policy and objectives, clearly defined processes, and records such as training, customer feedback, internal audits and management reviews. We explain exactly what the auditor will look at.'],
                ],
            ],
            'iso-14001' => [
                'audience' => ['Factories and industries', 'Hydropower and energy projects', 'Construction and infrastructure', 'Hotels and resorts', 'Hospitals managing medical waste', 'Suppliers to donor-funded projects'],
                'faqs' => [
                    ['Who needs ISO 14001 in Nepal?', 'Industries with emissions or waste, hydropower and infrastructure projects, and companies supplying international buyers or donor-funded projects that ask for proof of environmental management.'],
                    ['Does ISO 14001 help us follow environmental laws?', 'Yes. It gives you a simple system to list the legal requirements that apply to you, such as the Environment Protection Act and Rules, and to check that you keep meeting them.'],
                    ['Can ISO 14001 be combined with ISO 9001 and ISO 45001?', 'Yes. Many organisations run one integrated system and have all standards audited together, which saves time and cost.'],
                ],
            ],
            'iso-45001' => [
                'audience' => ['Construction companies', 'Factories and manufacturing', 'Hydropower projects', 'Hospitals and healthcare', 'Transport and logistics', 'Security service providers'],
                'faqs' => [
                    ['Why is ISO 45001 important for construction and industry in Nepal?', 'It reduces accidents on site, shows clients and lenders that you take worker safety seriously, and is increasingly requested in large and donor-funded projects.'],
                    ['Does ISO 45001 help with the Labour Act?', 'Yes. It gives you a structured way to meet the occupational safety and health duties in the Labour Act and to show your records during inspections.'],
                    ['Is OHSAS 18001 still valid?', 'No. OHSAS 18001 has been withdrawn and replaced by ISO 45001, so organisations now certify to ISO 45001.'],
                ],
            ],
            'iso-27001' => [
                'audience' => ['Banks, finance and insurance companies', 'IT and software companies', 'Payment and fintech providers', 'Hospitals holding patient records', 'BPO and outsourcing companies', 'Internet service providers and data centres'],
                'faqs' => [
                    ['Why do IT companies in Nepal need ISO 27001?', 'Foreign clients, banks and payment companies often require it before they share data or sign a contract. It proves you protect information properly.'],
                    ['Does ISO 27001 support Nepal Rastra Bank IT guidelines?', 'Banks and financial institutions follow Nepal Rastra Bank IT guidelines. ISO 27001 gives a recognised framework that supports many of the same security controls.'],
                    ['What changed in ISO/IEC 27001:2022?', 'The 2022 edition reorganised the security controls into 93 controls in four themes and added new ones, for example for cloud services and threat intelligence.'],
                ],
            ],
            'iso-22000' => [
                'audience' => ['Food and beverage manufacturers', 'Dairies', 'Bakeries and snack producers', 'Hotels, restaurants and caterers', 'Drinking water bottlers', 'Food exporters'],
                'faqs' => [
                    ['What is the difference between HACCP and ISO 22000?', 'HACCP is a method for controlling food safety hazards. ISO 22000 includes HACCP and adds a full management system around it, so it is recognised more widely by buyers.'],
                    ['Does ISO 22000 help with exports?', 'Yes. Importers and large retailers in India, the Gulf and beyond often ask for a recognised food safety certificate before buying.'],
                    ['Who in Nepal needs ISO 22000?', 'Any business that produces, processes, packs, stores or serves food: from dairies and water bottlers to hotels and caterers.'],
                ],
            ],
        ];
    }
}
