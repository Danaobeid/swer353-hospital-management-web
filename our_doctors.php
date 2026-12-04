<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <title>Our Doctors</title>

    <link rel="stylesheet" href="style.css">

    <style>
        .doctors-grid {
            display: grid;
            grid-template-columns: repeat(
                auto-fit, minmax(240px, 1fr)
            );
            gap: 20px;
            margin-top: 25px;
        }

        .doctor-card {
            background: #ffffff;
            border: 1px solid #d5e3df;
            border-top: 4px solid #075e63;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }

        .doctor-card h2 {
            font-size: 21px;
            color: #103e43;
            margin-bottom: 12px;
        }

        .doctor-card p {
            margin: 8px 0;
        }

        .doctor-icon {
            width: 55px;
            height: 55px;
            border-radius: 50%;
            background: #e5f1ed;
            color: #075e63;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            font-weight: bold;
        }

        #status {
            margin-top: 20px;
        }

        .error {
            color: #b42318;
        }

        .public-nav {
            background: #103e43;
            padding: 20px 10%;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .public-nav a {
            color: white;
            text-decoration: none;
            font-weight: bold;
        }

        .public-nav .login-link {
            background: #ffbe98;
            color: #103e43;
            padding: 12px 22px;
            border-radius: 25px;
        }
    </style>
</head>

<body>

    <header class="public-nav">
        <a href="our_doctors.php">Hospital</a>

        <a href="login.php" class="login-link">
            Login
        </a>
    </header>

    <main>

        <h1>Our Doctors</h1>

        <p>
            Meet our team of qualified doctors
            and explore their specializations.
        </p>

        <label for="search">Search Doctors</label>

        <input type="text"
               id="search"
               placeholder="Name or specialization">

        <button type="button" id="refreshBtn">
            Refresh
        </button>

        <p id="status" role="status"></p>

        <div id="doctorsList"
             class="doctors-grid">
        </div>

    </main>

    <script>

        let doctors = [];

        const doctorsList =
            document.getElementById('doctorsList');

        const status =
            document.getElementById('status');

        const search =
            document.getElementById('search');

        // Fetch doctors from Public API
        async function loadDoctors() {

            status.textContent = 'Loading doctors...';
            status.className = '';

            doctorsList.replaceChildren();

            try {

                const response = await fetch(
                    'api/public/doctors.php'
                );

                if (!response.ok) {
                    throw new Error('Request failed');
                }

                const data = await response.json();

                if (!Array.isArray(data)) {
                    throw new Error('Invalid response');
                }

                doctors = data;

                filterDoctors();

            } catch (error) {

                doctors = [];

                status.textContent =
                    'Unable to load doctors. Please try again.';

                status.className = 'error';
            }
        }

        // Display doctors
        function displayDoctors(list) {

            doctorsList.replaceChildren();

            status.textContent =
                list.length + ' doctor(s) found.';

            if (list.length === 0) {

                status.textContent = 'No doctors found.';

                return;
            }

            list.forEach(doctor => {

                const card = document.createElement('article');
                card.className = 'doctor-card';

                const icon = document.createElement('div');
                icon.className = 'doctor-icon';

                icon.textContent =
                    doctor.FirstName.charAt(0) +
                    doctor.LastName.charAt(0);

                const name = document.createElement('h2');

                name.textContent =
                    'Dr. ' + doctor.FirstName +
                    ' ' + doctor.LastName;

                const specialization =
                    document.createElement('p');

                specialization.textContent =
                    'Specialization: ' +
                    doctor.Specialization;

                const department =
                    document.createElement('p');

                department.textContent =
                    'Department: ' +
                    doctor.DepartmentName;

                card.append(
                    icon,
                    name,
                    specialization,
                    department
                );

                doctorsList.appendChild(card);
            });
        }

        // Search without reloading the page
        function filterDoctors() {

            const keyword =
                search.value.trim().toLowerCase();

            const filtered = doctors.filter(doctor => {

                const text = (
                    doctor.FirstName + ' ' +
                    doctor.LastName + ' ' +
                    doctor.Specialization + ' ' +
                    doctor.DepartmentName
                ).toLowerCase();

                return text.includes(keyword);
            });

            displayDoctors(filtered);
        }

        search.addEventListener(
            'input', filterDoctors
        );

        document.getElementById('refreshBtn')
            .addEventListener('click', loadDoctors);

        loadDoctors();

    </script>

</body>
</html>