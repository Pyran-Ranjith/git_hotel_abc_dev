            <!-- Retrive Generel settings -->
            <?php
            $stmt = $pdo->query("SELECT * FROM general_settings WHERE id = 1");
            $settings = $stmt->fetch(PDO::FETCH_ASSOC);

            $setting = $stmt->fetchAll();

            // $text = $settings['site_name'];
            $site_names_arr = explode(' ', $settings['site_name']);
            $i = count($site_names_arr);
            ?>
            
            <div class="flex items-center gap-4 group cursor-pointer">
                <!-- <img id="navLogo" src="./assets/images/<?= $settings['logo_icon_path'] ?>" width="125" height="100" -->
                <img id="navLogo" src="./assets/images/main_logo_icon_only.png" 
                class="w-14 h-14 md:w-16 md:h-16 rounded-full border-2 border-gold shadow-lg object-cover relative z-10 transform group-hover:scale-105 transition-transform duration-300"
                    alt="Red Lotus Logo"
                    onerror="this.style.display='none';this.nextElementSibling.style.display='flex'">

                <h1 class="font-kugile text-2xl md:text-3xl font-bold tracking-wider uppercase text-white group-hover:text-gold transition-colors duration-300 drop-shadow-sm">
                    <?= $site_names_arr[0] ?> <?= $site_names_arr[1] ?>
                    <!-- <?= $site_names_arr[2] ?>  -->
                    <br />
                    <!-- <span class="text-lg md:text-base tracking-[0.2em] font-normal block"><?= $site_names_arr[2] ?></span> -->
                </h1>
            </div>