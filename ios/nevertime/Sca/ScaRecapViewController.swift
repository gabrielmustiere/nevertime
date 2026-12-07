import UIKit

/// Récapitulatif natif de l'opération, construit depuis le `body` qui sera signé
/// (dynamic linking DSP2) : ce qui est affiché est exactement ce qui est signé.
final class ScaRecapViewController: UIViewController {
    private let body: [String: Any]
    private let onConfirm: () -> Void
    private let onCancel: () -> Void

    init(body: [String: Any], onConfirm: @escaping () -> Void, onCancel: @escaping () -> Void) {
        self.body = body
        self.onConfirm = onConfirm
        self.onCancel = onCancel
        super.init(nibName: nil, bundle: nil)
    }

    @available(*, unavailable)
    required init?(coder: NSCoder) { fatalError("init(coder:) has not been implemented") }

    override func viewDidLoad() {
        super.viewDidLoad()
        view.backgroundColor = .systemBackground
        title = "Valider le virement"
        navigationItem.leftBarButtonItem = UIBarButtonItem(systemItem: .cancel, primaryAction: UIAction { [weak self] _ in
            self?.onCancel()
        })

        let beneficiary = body["beneficiary"] as? [String: Any] ?? [:]
        let rows: [(String, String)] = [
            ("Montant", "\(body["amount"] as? String ?? "?") \(body["currency"] as? String ?? "")"),
            ("Bénéficiaire", beneficiary["name"] as? String ?? "?"),
            ("IBAN", beneficiary["iban"] as? String ?? "?"),
            ("Libellé", body["label"] as? String ?? ""),
        ]

        let stack = UIStackView()
        stack.axis = .vertical
        stack.spacing = 16
        for (label, value) in rows {
            let title = UILabel()
            title.text = label
            title.font = .preferredFont(forTextStyle: .caption1)
            title.textColor = .secondaryLabel
            let content = UILabel()
            content.text = value
            content.numberOfLines = 0
            content.font = label == "Montant" ? .systemFont(ofSize: 28, weight: .bold) : .preferredFont(forTextStyle: .body)
            let pair = UIStackView(arrangedSubviews: [title, content])
            pair.axis = .vertical
            pair.spacing = 2
            stack.addArrangedSubview(pair)
        }

        let confirm = UIButton(configuration: .filled())
        confirm.configuration?.title = "Confirmer"
        confirm.accessibilityIdentifier = "sca-recap-confirm"
        confirm.addAction(UIAction { [weak self] _ in self?.onConfirm() }, for: .primaryActionTriggered)
        stack.addArrangedSubview(confirm)

        stack.translatesAutoresizingMaskIntoConstraints = false
        view.addSubview(stack)
        NSLayoutConstraint.activate([
            stack.topAnchor.constraint(equalTo: view.safeAreaLayoutGuide.topAnchor, constant: 32),
            stack.leadingAnchor.constraint(equalTo: view.layoutMarginsGuide.leadingAnchor),
            stack.trailingAnchor.constraint(equalTo: view.layoutMarginsGuide.trailingAnchor),
        ])
    }
}
