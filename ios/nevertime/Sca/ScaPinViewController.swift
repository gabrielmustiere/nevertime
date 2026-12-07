import UIKit

/// Saisie native du PIN (6 chiffres) : le PIN ne quitte jamais cet écran pour le web.
final class ScaPinViewController: UIViewController, UITextFieldDelegate {
    /// Renvoie un message d'erreur à afficher, ou `nil` si l'écran peut se fermer.
    typealias Submit = (_ pin: String, _ enableBiometry: Bool) async -> String?

    private let heading: String
    private let message: String
    private let offersBiometry: Bool
    private let onSubmit: Submit
    private let onCancel: () -> Void

    private let field = UITextField()
    private let errorLabel = UILabel()
    private let biometrySwitch = UISwitch()
    private let confirmButton = UIButton(configuration: .filled())

    init(heading: String, message: String, offersBiometry: Bool = false, onSubmit: @escaping Submit, onCancel: @escaping () -> Void) {
        self.heading = heading
        self.message = message
        self.offersBiometry = offersBiometry
        self.onSubmit = onSubmit
        self.onCancel = onCancel
        super.init(nibName: nil, bundle: nil)
    }

    @available(*, unavailable)
    required init?(coder: NSCoder) { fatalError("init(coder:) has not been implemented") }

    override func viewDidLoad() {
        super.viewDidLoad()
        view.backgroundColor = .systemBackground
        title = heading
        navigationItem.leftBarButtonItem = UIBarButtonItem(systemItem: .cancel, primaryAction: UIAction { [weak self] _ in
            self?.onCancel()
        })

        let messageLabel = UILabel()
        messageLabel.text = message
        messageLabel.numberOfLines = 0
        messageLabel.textAlignment = .center
        messageLabel.textColor = .secondaryLabel

        field.isSecureTextEntry = true
        field.keyboardType = .numberPad
        field.textAlignment = .center
        field.font = .monospacedDigitSystemFont(ofSize: 32, weight: .semibold)
        field.placeholder = "••••••"
        field.delegate = self
        field.accessibilityIdentifier = "sca-pin-field"
        field.addAction(UIAction { [weak self] _ in self?.refreshButton() }, for: .editingChanged)

        errorLabel.textColor = .systemRed
        errorLabel.numberOfLines = 0
        errorLabel.textAlignment = .center
        errorLabel.font = .preferredFont(forTextStyle: .footnote)

        confirmButton.configuration?.title = "Valider"
        confirmButton.isEnabled = false
        confirmButton.addAction(UIAction { [weak self] _ in self?.submit() }, for: .primaryActionTriggered)

        let stack = UIStackView(arrangedSubviews: [messageLabel, field, errorLabel])
        if offersBiometry {
            let label = UILabel()
            label.text = "Activer Face ID / Touch ID"
            let row = UIStackView(arrangedSubviews: [label, biometrySwitch])
            stack.addArrangedSubview(row)
        }
        stack.addArrangedSubview(confirmButton)
        stack.axis = .vertical
        stack.spacing = 20
        stack.translatesAutoresizingMaskIntoConstraints = false
        view.addSubview(stack)
        NSLayoutConstraint.activate([
            stack.topAnchor.constraint(equalTo: view.safeAreaLayoutGuide.topAnchor, constant: 32),
            stack.leadingAnchor.constraint(equalTo: view.layoutMarginsGuide.leadingAnchor),
            stack.trailingAnchor.constraint(equalTo: view.layoutMarginsGuide.trailingAnchor),
        ])
    }

    override func viewDidAppear(_ animated: Bool) {
        super.viewDidAppear(animated)
        field.becomeFirstResponder()
    }

    func textField(_ textField: UITextField, shouldChangeCharactersIn range: NSRange, replacementString string: String) -> Bool {
        let current = (textField.text ?? "") as NSString
        let updated = current.replacingCharacters(in: range, with: string)
        return updated.count <= 6 && updated.allSatisfy(\.isNumber)
    }

    private func refreshButton() {
        confirmButton.isEnabled = field.text?.count == 6
    }

    private func submit() {
        guard let pin = field.text, pin.count == 6 else { return }
        confirmButton.isEnabled = false
        Task {
            let error = await onSubmit(pin, biometrySwitch.isOn)
            errorLabel.text = error
            field.text = ""
            refreshButton()
        }
    }
}
