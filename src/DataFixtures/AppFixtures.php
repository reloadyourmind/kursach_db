<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\AssistanceProvided;
use App\Entity\AuditLog;
use App\Entity\Beneficiary;
use App\Entity\Category;
use App\Entity\Charity;
use App\Entity\Donation;
use App\Entity\Donor;
use App\Entity\Event;
use App\Entity\Project;
use App\Entity\ProjectDonation;
use App\Entity\Role;
use App\Entity\User;
use App\Entity\Volunteer;
use App\Entity\VolunteerAssignment;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $roles = $this->ensureRoles($manager);
        $users = $this->createUsers($manager, $roles);
        $categories = $this->createCategories($manager);
        $charities = $this->createCharities($manager, $categories, $users);
        $donors = $this->createDonors($manager, $users);
        $projects = $this->createProjects($manager, $charities);
        $donationBalances = $this->createDonations($manager, $donors, $charities, $projects);
        $volunteers = $this->createVolunteers($manager, $projects, $users['volunteer1'] ?? null);
        $beneficiaries = $this->createBeneficiaries($manager);
        $this->createAssistance($manager, $charities, $projects, $beneficiaries, $donationBalances);
        $this->createEvents($manager, $charities);
        $this->createAuditLogs($manager, $users);

        $manager->flush();
    }

    /** @return array<string, Role> */
    private function ensureRoles(ObjectManager $manager): array
    {
        $map = [];
        $definitions = [
            Role::ADMIN => 'Администратор',
            Role::MANAGER => 'Менеджер фонда',
            Role::VOLUNTEER => 'Волонтёр',
            Role::USER => 'Пользователь',
        ];

        $repo = $manager->getRepository(Role::class);
        foreach ($definitions as $name => $description) {
            $role = $repo->findOneBy(['name' => $name]);
            if (!$role) {
                $role = (new Role())->setName($name)->setDescription($description);
                $manager->persist($role);
            }
            $map[$name] = $role;
        }

        return $map;
    }

    /** @param array<string, Role> $roles
     * @return array<string, User>
     */
    private function createUsers(ObjectManager $manager, array $roles): array
    {
        $repo = $manager->getRepository(User::class);
        $definitions = [
            'admin' => ['email' => 'admin@charity.of.by', 'role' => Role::ADMIN],
            'manager1' => ['email' => 'manager1@charity.of.by', 'role' => Role::MANAGER],
            'manager2' => ['email' => 'manager2@charity.of.by', 'role' => Role::MANAGER],
            'volunteer1' => ['email' => 'volunteer@charity.of.by', 'role' => Role::VOLUNTEER],
            'user1' => ['email' => 'donor@charity.of.by', 'role' => Role::USER],
        ];

        $users = [];
        foreach ($definitions as $username => $data) {
            $existing = $repo->findOneBy(['email' => $data['email']]);
            if ($existing) {
                $users[$username] = $existing;
                continue;
            }

            $user = (new User())
                ->setUsername($username)
                ->setEmail($data['email'])
                ->setRole($roles[$data['role']]);
            $user->setPassword($this->passwordHasher->hashPassword($user, 'password123'));
            $manager->persist($user);
            $users[$username] = $user;
        }

        return $users;
    }

    /** @return list<Category> */
    private function createCategories(ObjectManager $manager): array
    {
        $names = [
            ['Здоровье', 'Медицинская и социальная помощь'],
            ['Образование', 'Поддержка школ, студентов и детских центров'],
            ['Экология', 'Охрана природы и устойчивое развитие'],
            ['Социальная помощь', 'Поддержка уязвимых групп населения'],
            ['Культура', 'Сохранение культурного наследия'],
        ];

        $categories = [];
        foreach ($names as [$name, $description]) {
            $category = (new Category())->setName($name)->setDescription($description);
            $manager->persist($category);
            $categories[] = $category;
        }

        return $categories;
    }

    /** @param list<Category> $categories
     * @param array<string, User> $users
     * @return list<Charity>
     */
    private function createCharities(ObjectManager $manager, array $categories, array $users): array
    {
        $data = [
            ['Добрый след', 'BY-1001', '2010-03-15', 'Помощь детям-сиротам', 'Минск, info@dobry-sled.by', [0, 3], 'manager1'],
            ['Надежда', 'BY-1002', '2012-07-01', 'Поддержка онкобольных', 'Гомель, contact@nadezhda.by', [0, 3], 'manager2'],
            ['Зелёный мир', 'BY-1003', '2015-01-20', 'Экологические инициативы', 'Брест, hello@greenworld.by', [2], null],
            ['Знание для всех', 'BY-1004', '2018-09-10', 'Образовательные программы', 'Витебск, edu@znanye.by', [1, 4], null],
            ['Сердце города', 'BY-1005', '2008-11-05', 'Социальная адаптация', 'Могилёв, office@heart.by', [3, 4], null],
        ];

        $charities = [];
        foreach ($data as [$name, $reg, $date, $desc, $contact, $catIndexes, $managerKey]) {
            $charity = (new Charity())
                ->setName($name)
                ->setRegNumber($reg)
                ->setFoundationDate(new \DateTimeImmutable($date))
                ->setDescription($desc)
                ->setContactInfo($contact);

            if ($managerKey !== null && isset($users[$managerKey])) {
                $charity->setManagerUser($users[$managerKey]);
            }

            foreach ($catIndexes as $index) {
                $charity->addCategory($categories[$index]);
            }
            $manager->persist($charity);
            $charities[] = $charity;
        }

        return $charities;
    }

    /** @param array<string, User> $users
     * @return list<Donor>
     */
    private function createDonors(ObjectManager $manager, array $users): array
    {
        $donors = [];
        $individuals = [
            ['Иван', 'Петров', 'ivan.petrov@mail.by'],
            ['Мария', 'Сидорова', 'maria.s@mail.by'],
            ['Алексей', 'Козлов', 'alex.k@mail.by'],
            ['Елена', 'Новикова', 'elena.n@mail.by'],
            ['Дмитрий', 'Волков', 'd.volkov@mail.by'],
            ['Ольга', 'Морозова', 'olga.m@mail.by'],
            ['Сергей', 'Лебедев', 'sergey.l@mail.by'],
            ['Анна', 'Соколова', 'anna.s@mail.by'],
        ];

        foreach ($individuals as [$first, $last, $email]) {
            $donor = (new Donor())
                ->setFirstName($first)
                ->setLastName($last)
                ->setEmail($email)
                ->setPhone('+37529'.random_int(1000000, 9999999))
                ->setType(Donor::TYPE_INDIVIDUAL);
            $manager->persist($donor);
            $donors[] = $donor;
        }

        $corporates = [
            ['TechBel', 'Solutions', 'corp@techbel.by'],
            ['AgroPlus', 'Group', 'info@agroplus.by'],
            ['BuildPro', 'LLC', 'donate@buildpro.by'],
            ['MediaStar', 'Agency', 'pr@mediastar.by'],
        ];

        foreach ($corporates as [$first, $last, $email]) {
            $donor = (new Donor())
                ->setFirstName($first)
                ->setLastName($last)
                ->setEmail($email)
                ->setType(Donor::TYPE_CORPORATE);
            $manager->persist($donor);
            $donors[] = $donor;
        }

        if (isset($users['user1'])) {
            $linkedDonor = (new Donor())
                ->setUser($users['user1'])
                ->setFirstName('Тест')
                ->setLastName('Донор')
                ->setEmail($users['user1']->getEmail())
                ->setType(Donor::TYPE_INDIVIDUAL);
            $manager->persist($linkedDonor);
            $donors[] = $linkedDonor;
        }

        return $donors;
    }

    /** @param list<Charity> $charities
     * @return list<Project>
     */
    private function createProjects(ObjectManager $manager, array $charities): array
    {
        $definitions = [
            [$charities[0], 'Летний лагерь для детей', 'Организация летнего отдыха', '2025-04-01', '2026-08-31', '50000.00', '32500.00'],
            [$charities[0], 'Школьные принадлежности', 'Сбор канцтоваров', '2025-09-01', '2026-06-30', '15000.00', '9800.00'],
            [$charities[1], 'Лекарства для пациентов', 'Закупка медикаментов', '2025-01-01', '2026-12-31', '80000.00', '61200.00'],
            [$charities[2], 'Посадка деревьев', 'Высадка 5000 саженцев', '2025-03-01', '2026-05-31', '20000.00', '18750.00'],
            [$charities[2], 'Уборка водоёмов', 'Эко-акция на озёрах', '2025-06-01', '2026-09-30', '12000.00', '5400.00'],
            [$charities[3], 'Стипендии студентам', 'Поддержка талантливой молодёжи', '2025-02-01', '2026-07-31', '60000.00', '42000.00'],
            [$charities[4], 'Продуктовые наборы', 'Помощь малоимущим семьям', '2025-01-15', '2026-12-15', '35000.00', '28900.00'],
            [$charities[4], 'Центр дневного пребывания', 'Сопровождение пожилых людей', '2024-06-01', '2026-06-01', '90000.00', '90000.00'],
        ];

        $projects = [];
        foreach ($definitions as [$charity, $name, $desc, $start, $end, $target, $current]) {
            $status = (float) $current >= (float) $target ? Project::STATUS_COMPLETED : Project::STATUS_ACTIVE;
            $project = (new Project())
                ->setCharity($charity)
                ->setName($name)
                ->setDescription($desc)
                ->setStartDate(new \DateTimeImmutable($start))
                ->setEndDate(new \DateTimeImmutable($end))
                ->setTargetBudget($target)
                ->setCurrentBudget($current)
                ->setStatus($status);
            $manager->persist($project);
            $projects[] = $project;
        }

        return $projects;
    }

    /** @param list<Donor> $donors
     * @param list<Charity> $charities
     * @param list<Project> $projects
     * @return array<int, float> charitable balance per charity (spl_object_id => total completed donations)
     */
    private function createDonations(ObjectManager $manager, array $donors, array $charities, array $projects): array
    {
        $purposes = ['Целевое пожертвование', 'Общая поддержка', 'Экстренный сбор', 'Корпоративный взнос'];
        $months = 12;

        $balances = [];
        foreach ($charities as $charity) {
            $balances[spl_object_id($charity)] = 0.0;
        }

        for ($i = 0; $i < 45; ++$i) {
            $donor = $donors[array_rand($donors)];
            $charity = $charities[array_rand($charities)];
            $amount = (string) (random_int(50, 5000) + random_int(0, 99) / 100);
            $date = new \DateTimeImmutable(sprintf('-%d days', random_int(1, $months * 30)));

            $donation = (new Donation())
                ->setDonor($donor)
                ->setCharity($charity)
                ->setAmount($amount)
                ->setDonationDate($date)
                ->setPurpose($purposes[array_rand($purposes)])
                ->setStatus(Donation::STATUS_COMPLETED);
            $manager->persist($donation);

            $balances[spl_object_id($charity)] += (float) $amount;

            $charityProjects = array_values(array_filter(
                $projects,
                static fn (Project $p): bool => $p->getCharity() === $charity && $p->getStatus() === Project::STATUS_ACTIVE
            ));

            if ($charityProjects !== []) {
                $project = $charityProjects[array_rand($charityProjects)];
                $allocated = (string) min((float) $amount, (float) $amount * 0.8);
                $pd = (new ProjectDonation())
                    ->setDonation($donation)
                    ->setProject($project)
                    ->setAmountAllocated(number_format((float) $allocated, 2, '.', ''));
                $manager->persist($pd);
                $donation->addProjectDonation($pd);
            }
        }

        return $balances;
    }

    /** @param list<Project> $projects
     * @return list<Volunteer>
     */
    private function createVolunteers(ObjectManager $manager, array $projects, ?User $linkedUser = null): array
    {
        $volunteersData = [
            ['Андрей', 'Белый', 'Логистика, организация мероприятий'],
            ['Ксения', 'Романова', 'Медицинское образование'],
            ['Павел', 'Жук', 'IT, веб-разработка'],
            ['Виктория', 'Орлова', 'Педагогика'],
            ['Максим', 'Громов', 'Экология'],
            ['Татьяна', 'Кузнецова', 'Бухгалтерия'],
            ['Игорь', 'Яковлев', 'Юриспруденция'],
            ['Наталья', 'Фёдорова', 'Психология'],
        ];

        $volunteers = [];
        foreach ($volunteersData as $index => [$first, $last, $skills]) {
            $email = strtolower($first).'.'.strtolower($last).'@volunteer.by';
            if ($index === 2 && $linkedUser !== null) {
                $email = $linkedUser->getEmail();
            }

            $volunteer = (new Volunteer())
                ->setFirstName($first)
                ->setLastName($last)
                ->setEmail($email)
                ->setSkills($skills);

            if ($index === 2 && $linkedUser !== null) {
                $volunteer->setUser($linkedUser);
            }

            $manager->persist($volunteer);
            $volunteers[] = $volunteer;
        }

        for ($i = 0; $i < 14; ++$i) {
            $assignment = (new VolunteerAssignment())
                ->setVolunteer($volunteers[array_rand($volunteers)])
                ->setProject($projects[array_rand($projects)])
                ->setRole(['Координатор', 'Волонтёр', 'Наставник', 'Логист'][array_rand(['Координатор', 'Волонтёр', 'Наставник', 'Логист'])])
                ->setHoursWorked((string) random_int(10, 160))
                ->setStartDate(new \DateTimeImmutable(sprintf('-%d days', random_int(30, 300))))
                ->setEndDate(random_int(0, 1) ? new \DateTimeImmutable(sprintf('-%d days', random_int(1, 20))) : null);
            $manager->persist($assignment);
        }

        return $volunteers;
    }

    /** @return list<Beneficiary> */
    private function createBeneficiaries(ObjectManager $manager): array
    {
        $data = [
            ['Семья Ивановых', 'family', 'Нуждается в продовольственной помощи'],
            ['Детский дом №3', 'organization', 'Требуются канцтовары и одежда'],
            ['Пётр Семёнов', 'individual', 'Инвалидность, нужна реабилитация'],
            ['Центр «Радость»', 'organization', 'Дневной уход для пожилых'],
            ['Марина Климова', 'individual', 'Одинокая мама, двое детей'],
            ['Приют «Надежда»', 'organization', 'Содержание животных'],
        ];

        $beneficiaries = [];
        foreach ($data as [$name, $type, $needs]) {
            $beneficiary = (new Beneficiary())
                ->setName($name)
                ->setType($type)
                ->setContactInfo('Минск и область')
                ->setNeedsDescription($needs);
            $manager->persist($beneficiary);
            $beneficiaries[] = $beneficiary;
        }

        return $beneficiaries;
    }

    /** @param list<Charity> $charities
     * @param list<Project> $projects
     * @param list<Beneficiary> $beneficiaries
     * @param array<int, float> $balances available funds per charity (spl_object_id => amount)
     */
    private function createAssistance(ObjectManager $manager, array $charities, array $projects, array $beneficiaries, array $balances): void
    {
        $types = [AssistanceProvided::TYPE_FINANCIAL, AssistanceProvided::TYPE_MATERIAL, AssistanceProvided::TYPE_SERVICE];

        for ($i = 0; $i < 18; ++$i) {
            $charity = $charities[array_rand($charities)];
            $type = $types[array_rand($types)];
            $amount = random_int(100, 8000);
            $key = spl_object_id($charity);

            if ($type === AssistanceProvided::TYPE_FINANCIAL) {
                $available = $balances[$key] ?? 0.0;

                if ($available < 100.0) {
                    $type = AssistanceProvided::TYPE_MATERIAL;
                } else {
                    $amount = random_int(100, (int) min(8000.0, floor($available)));
                    $balances[$key] = $available - $amount;
                }
            }

            $assistance = (new AssistanceProvided())
                ->setCharity($charity)
                ->setBeneficiary($beneficiaries[array_rand($beneficiaries)])
                ->setProject($projects[array_rand($projects)])
                ->setAssistanceType($type)
                ->setAmountValue((string) $amount)
                ->setDateProvided(new \DateTimeImmutable(sprintf('-%d days', random_int(1, 365))));
            $manager->persist($assistance);
        }
    }

    /** @param list<Charity> $charities */
    private function createEvents(ObjectManager $manager, array $charities): void
    {
        $events = [
            ['Благотворительный забег', '2025-05-20', 'Минск, парк Победы', '5000.00'],
            ['Ярмарка добра', '2025-12-15', 'Гомель, центр города', '3000.00'],
            ['Эко-субботник', '2026-04-12', 'Брест, набережная', '1500.00'],
            ['День донора', '2025-11-08', 'Витебск', '2000.00'],
            ['Новогодний концерт', '2025-12-28', 'Могилёв', '4500.00'],
            ['Образовательный форум', '2026-02-14', 'Минск', '6000.00'],
        ];

        foreach ($events as $index => [$name, $date, $location, $budget]) {
            $event = (new Event())
                ->setCharity($charities[$index % count($charities)])
                ->setName($name)
                ->setEventDate(new \DateTimeImmutable($date))
                ->setLocation($location)
                ->setBudget($budget)
                ->setDescription('Открытое мероприятие фонда');
            $manager->persist($event);
        }
    }

    /** @param array<string, User> $users */
    private function createAuditLogs(ObjectManager $manager, array $users): void
    {
        $logs = [
            ['INSERT', 'charities', 1, null, ['name' => 'Добрый след']],
            ['UPDATE', 'projects', 3, ['current_budget' => '50000'], ['current_budget' => '61200']],
            ['INSERT', 'donations', 12, null, ['amount' => '1500.00']],
            ['UPDATE', 'users', 2, ['role' => 'ROLE_USER'], ['role' => 'ROLE_MANAGER']],
            ['DELETE', 'events', 4, ['name' => 'Отменённый пикник'], null],
        ];

        foreach ($logs as [$action, $table, $recordId, $old, $new]) {
            $log = (new AuditLog())
                ->setUser($users['admin'])
                ->setAction($action)
                ->setTableName($table)
                ->setRecordId($recordId)
                ->setOldData($old)
                ->setNewData($new)
                ->setCreatedAt(new \DateTimeImmutable(sprintf('-%d days', random_int(1, 60))));
            $manager->persist($log);
        }
    }
}
