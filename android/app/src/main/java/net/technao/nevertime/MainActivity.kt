package net.technao.nevertime

import android.os.Bundle
import android.view.View
import androidx.activity.enableEdgeToEdge
import androidx.core.splashscreen.SplashScreen.Companion.installSplashScreen
import dev.hotwire.navigation.activities.HotwireActivity
import dev.hotwire.navigation.navigator.NavigatorConfiguration
import dev.hotwire.navigation.tabs.HotwireBottomNavigationController
import dev.hotwire.navigation.tabs.HotwireBottomTab
import dev.hotwire.navigation.tabs.navigatorConfigurations
import dev.hotwire.navigation.util.applyDefaultImeWindowInsets

const val ROOT_URL = "https://nevertime.wip"

private const val SELECTED_TAB_INDEX = "selected_tab_index"

/** Mêmes sections que la navigation web (`templates/bank/base.html.twig`). */
private val mainTabs = listOf(
    HotwireBottomTab(
        title = "Comptes",
        iconResId = R.drawable.ic_tab_accounts,
        configuration = NavigatorConfiguration(
            name = "accounts",
            startLocation = ROOT_URL,
            navigatorHostId = R.id.accounts_nav_host
        )
    ),
    HotwireBottomTab(
        title = "Cartes",
        iconResId = R.drawable.ic_tab_cards,
        configuration = NavigatorConfiguration(
            name = "cards",
            startLocation = "$ROOT_URL/cartes",
            navigatorHostId = R.id.cards_nav_host
        )
    ),
    HotwireBottomTab(
        title = "Profil",
        iconResId = R.drawable.ic_tab_profile,
        configuration = NavigatorConfiguration(
            name = "profile",
            startLocation = "$ROOT_URL/profil",
            navigatorHostId = R.id.profile_nav_host
        )
    )
)

class MainActivity : HotwireActivity() {
    private var selectedTabIndex = 0

    override fun onCreate(savedInstanceState: Bundle?) {
        installSplashScreen()
        enableEdgeToEdge()
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_main)
        findViewById<View>(R.id.nav_hosts).applyDefaultImeWindowInsets()

        // Onglet conservé quand l'activité est recréée (rotation, changement de thème).
        selectedTabIndex = savedInstanceState?.getInt(SELECTED_TAB_INDEX) ?: 0

        // Seul l'onglet sélectionné se charge au démarrage (sinon une modale de connexion par onglet).
        HotwireBottomNavigationController(this, findViewById(R.id.bottom_nav), lazyLoadTabs = true).apply {
            load(mainTabs, selectedTabIndex)
            setOnTabSelectedListener { index, _ -> selectedTabIndex = index }
        }
    }

    override fun onSaveInstanceState(outState: Bundle) {
        super.onSaveInstanceState(outState)
        outState.putInt(SELECTED_TAB_INDEX, selectedTabIndex)
    }

    override fun navigatorConfigurations() = mainTabs.navigatorConfigurations
}
