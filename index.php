<?php


declare(strict_types=1);

session_start();

// Initialize book collection with sample data
$bookRepository = [
    [
        'id' => 1,
        'title' => 'The Great Gatsby',
        'author' => 'F. Scott Fitzgerald',
        'genre' => 'Fiction',
        'year' => 1925,
        'pages' => 180
    ],
    [
        'id' => 2,
        'title' => 'Sapiens: A Brief History of Humankind',
        'author' => 'Yuval Noah Harari',
        'genre' => 'History',
        'year' => 2011,
        'pages' => 512
    ],
    [
        'id' => 3,
        'title' => 'Clean Code',
        'author' => 'Robert C. Martin',
        'genre' => 'Technology',
        'year' => 2008,
        'pages' => 464
    ]
];

// Define valid genres for dropdown validation
$validGenres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

// Application state variables
$validationErrors = [];
$formData = [];
$editingBookId = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : 0;
$isEditingMode = $editingBookId > 0;
$userFeedback = '';

// Process form submission for adding/updating books
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'save') {
    
    // Sanitize and extract form inputs
    $formData = [
        'title' => trim(htmlspecialchars($_POST['title'] ?? '', ENT_QUOTES, 'UTF-8')),
        'author' => trim(htmlspecialchars($_POST['author'] ?? '', ENT_QUOTES, 'UTF-8')),
        'genre' => trim(htmlspecialchars($_POST['genre'] ?? '', ENT_QUOTES, 'UTF-8')),
        'year' => trim(htmlspecialchars($_POST['year'] ?? '', ENT_QUOTES, 'UTF-8')),
        'pages' => trim(htmlspecialchars($_POST['pages'] ?? '', ENT_QUOTES, 'UTF-8'))
    ];

    // Comprehensive form validation
    $validationErrors = validateBookData($formData, $validGenres);
    
    // Verify book exists for editing
    $targetBook = null;
    if ($isEditingMode && empty($validationErrors)) {
        $targetBook = findBookById($bookRepository, $editingBookId);
        if (!$targetBook) {
            $validationErrors['general'] = 'The requested book could not be found for editing.';
        }
    }

    // Process valid submissions
    if (empty($validationErrors)) {
        if ($isEditingMode) {
            updateBook($bookRepository, $editingBookId, $formData);
            $_SESSION["userFeedback"] = "Book updated successfully!";
        } else {
            $newBookId = generateNextBookId($bookRepository);
            $newBook = array_merge(['id' => $newBookId], array_map(function($value) {
                return is_numeric($value) ? (int)$value : $value;
            }, $formData));
            $bookRepository[] = $newBook;
            $_SESSION["userFeedback"] = "Book added successfully!";
        }
        
        // Clear form and redirect to maintain clean URLs
        $formData = [];
        $redirectUrl = $isEditingMode ? "?edit_id=$editingBookId" : '';
        header("Location: index.php$redirectUrl");
        exit;
    }
}

// Handle book deletion
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_id'])) {
    $deleteId = (int)$_POST['delete_id'];
    $bookRepository = array_values(array_filter($bookRepository, function($book) use ($deleteId) {
        return $book['id'] !== $deleteId;
    }));
    $_SESSION["userFeedback"] = "Book deleted successfully!";
    header("Location: index.php");
    exit;
}

// Retrieve success messages from session
if (isset($_SESSION["userFeedback"])) {
    $userFeedback = $_SESSION["userFeedback"];
    unset($_SESSION["userFeedback"]);
}

// Populate form with existing book data for editing
if ($isEditingMode) {
    $targetBook = findBookById($bookRepository, $editingBookId);
    if ($targetBook) {
        $formData = [
            'title' => htmlspecialchars($targetBook['title']),
            'author' => htmlspecialchars($targetBook['author']),
            'genre' => htmlspecialchars($targetBook['genre']),
            'year' => $targetBook['year'],
            'pages' => $targetBook['pages']
        ];
    }
}

/**
 * Validate book form data against business rules
 */
function validateBookData(array $data, array $genres): array {
    $errors = [];
    
    // Title validation: required, 3-120 characters
    if (empty($data['title']) || strlen($data['title']) < 3 || strlen($data['title']) > 120) {
        $errors['title'] = 'Title is required and must be between 3-120 characters.';
    }
    
    // Author validation: required, at least two words
    if (empty($data['author']) || substr_count($data['author'], ' ') < 1) {
        $errors['author'] = 'Author name is required and must include at least first and last name.';
    }
    
    // Genre validation: required, must be from predefined list
    if (empty($data['genre']) || !in_array($data['genre'], $genres, true)) {
        $errors['genre'] = 'Please select a valid genre from the dropdown.';
    }
    
    // Year validation: 4-digit integer between 1000 and current year
    $currentYear = (int)date("Y");
    if (empty($data['year']) || !ctype_digit($data['year']) || strlen($data['year']) !== 4 || 
        (int)$data['year'] < 1000 || (int)$data['year'] > $currentYear) {
        $errors['year'] = "Publication year must be a 4-digit number between 1000 and $currentYear.";
    }
    
    // Pages validation: positive integer
    if (empty($data['pages']) || !ctype_digit($data['pages']) || (int)$data['pages'] <= 0) {
        $errors['pages'] = 'Number of pages must be a positive integer greater than 0.';
    }
    
    return $errors;
}

/**
 * Find book by ID in repository
 */
function findBookById(array $books, int $id): ?array {
    foreach ($books as $book) {
        if ($book['id'] === $id) {
            return $book;
        }
    }
    return null;
}

/**
 * Update existing book in repository
 */
function updateBook(array &$books, int $bookId, array $data): void {
    foreach ($books as &$book) {
        if ($book['id'] === $bookId) {
            $book['title'] = $data['title'];
            $book['author'] = $data['author'];
            $book['genre'] = $data['genre'];
            $book['year'] = (int)$data['year'];
            $book['pages'] = (int)$data['pages'];
            break;
        }
    }
}

/**
 * Generate sequential ID for new books
 */
function generateNextBookId(array $books): int {
    $maxId = 0;
    foreach ($books as $book) {
        if ($book['id'] > $maxId) {
            $maxId = $book['id'];
        }
    }
    return $maxId + 1;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Book Library Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <!-- Book Management Form -->
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card shadow-lg border-0">
                    <div class="card-header bg-gradient bg-primary text-white border-0">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-book fs-4 me-2"></i>
                            <h4 class="mb-0 fw-bold"><?php echo $isEditingMode ? 'Edit Book Record' : 'Add New Book'; ?></h4>
                        </div>
                    </div>
                    
                    <div class="card-body p-4">
                        <!-- Success Feedback -->
                        <?php if ($userFeedback): ?>
                            <div class="alert alert-success alert-dismissible fade show border-0" role="alert">
                                <i class="fas fa-check-circle me-2"></i>
                                <?php echo htmlspecialchars($userFeedback); ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <!-- Validation Summary -->
                        <?php if (!empty($validationErrors) && !isset($validationErrors['general'])): ?>
                            <div class="alert alert-warning border-0" role="alert">
                                <i class="fas fa-exclamation-triangle me-2"></i>
                                Please address the following validation issues:
                            </div>
                        <?php endif; ?>

                        <!-- Book Form -->
                        <form method="POST">
                            <input type="hidden" name="action" value="save">
                            
                            <div class="mb-3">
                                <label for="title" class="form-label fw-semibold">
                                    <i class="fas fa-heading text-primary me-1"></i>Book Title
                                </label>
                                <input type="text" 
                                       class="form-control <?php echo isset($validationErrors['title']) ? 'is-invalid' : ''; ?>" 
                                       id="title" 
                                       name="title" 
                                       value="<?php echo $formData['title'] ?? ''; ?>" 
                                       required 
                                       maxlength="120">
                                <?php if (isset($validationErrors['title'])): ?>
                                    <div class="invalid-feedback"><?php echo htmlspecialchars($validationErrors['title']); ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="author" class="form-label fw-semibold">
                                    <i class="fas fa-user text-primary me-1"></i>Author
                                </label>
                                <input type="text" 
                                       class="form-control <?php echo isset($validationErrors['author']) ? 'is-invalid' : ''; ?>" 
                                       id="author" 
                                       name="author" 
                                       value="<?php echo $formData['author'] ?? ''; ?>" 
                                       required>
                                <?php if (isset($validationErrors['author'])): ?>
                                    <div class="invalid-feedback"><?php echo htmlspecialchars($validationErrors['author']); ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <label for="genre" class="form-label fw-semibold">
                                    <i class="fas fa-tags text-primary me-1"></i>Genre
                                </label>
                                <select class="form-select <?php echo isset($validationErrors['genre']) ? 'is-invalid' : ''; ?>" 
                                        id="genre" 
                                        name="genre" 
                                        required>
                                    <option value="">Choose a genre...</option>
                                    <?php foreach ($validGenres as $genre): ?>
                                        <option value="<?php echo htmlspecialchars($genre); ?>" 
                                                <?php echo ($formData['genre'] ?? '') === $genre ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($genre); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($validationErrors['genre'])): ?>
                                    <div class="invalid-feedback"><?php echo htmlspecialchars($validationErrors['genre']); ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="year" class="form-label fw-semibold">
                                        <i class="fas fa-calendar text-primary me-1"></i>Year
                                    </label>
                                    <input type="number" 
                                           class="form-control <?php echo isset($validationErrors['year']) ? 'is-invalid' : ''; ?>" 
                                           id="year" 
                                           name="year" 
                                           value="<?php echo htmlspecialchars($formData['year'] ?? ''); ?>" 
                                           min="1000" 
                                           max="<?php echo date('Y'); ?>" 
                                           required>
                                    <?php if (isset($validationErrors['year'])): ?>
                                        <div class="invalid-feedback"><?php echo htmlspecialchars($validationErrors['year']); ?></div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="pages" class="form-label fw-semibold">
                                        <i class="fas fa-file-text text-primary me-1"></i>Pages
                                    </label>
                                    <input type="number" 
                                           class="form-control <?php echo isset($validationErrors['pages']) ? 'is-invalid' : ''; ?>" 
                                           id="pages" 
                                           name="pages" 
                                           value="<?php echo htmlspecialchars($formData['pages'] ?? ''); ?>" 
                                           min="1" 
                                           required>
                                    <?php if (isset($validationErrors['pages'])): ?>
                                        <div class="invalid-feedback"><?php echo htmlspecialchars($validationErrors['pages']); ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">
                                <i class="fas fa-save me-2"></i>
                                <?php echo $isEditingMode ? 'Update Book Record' : 'Add New Book'; ?>
                            </button>
                            
                            <?php if ($isEditingMode): ?>
                                <a href="index.php" class="btn btn-outline-secondary w-100 mt-2 py-2">
                                    <i class="fas fa-times me-2"></i>Cancel Editing
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Book Library Display -->
            <div class="col-lg-8 col-md-6">
                <div class="card shadow-lg border-0">
                    <div class="card-header bg-gradient bg-success text-white border-0">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-library fs-4 me-2"></i>
                                <h4 class="mb-0 fw-bold d-inline">Book Library</h4>
                                <span class="badge bg-light text-dark ms-2 fs-6"><?php echo count($bookRepository); ?> books</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-body p-0">
                        <?php if (empty($bookRepository)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-books fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Your library is empty</h5>
                                <p class="text-muted">Start building your collection by adding your first book using the form above.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0 align-middle">
                                    <thead class="table-dark">
                                        <tr>
                                            <th><i class="fas fa-hashtag"></i></th>
                                            <th><i class="fas fa-book"></i> Title</th>
                                            <th><i class="fas fa-user"></i> Author</th>
                                            <th><i class="fas fa-tag"></i> Genre</th>
                                            <th><i class="fas fa-calendar"></i> Year</th>
                                            <th><i class="fas fa-file-alt"></i> Pages</th>
                                            <th><i class="fas fa-cogs"></i> Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($bookRepository as $book): ?>
                                            <tr class="table-hover">
                                                <td class="fw-bold"><?php echo $book['id']; ?></td>
                                                <td class="fw-semibold"><?php echo htmlspecialchars($book['title']); ?></td>
                                                <td><?php echo htmlspecialchars($book['author']); ?></td>
                                                <td>
                                                    <span class="badge bg-secondary-subtle text-dark px-3 py-2 fs-6">
                                                        <?php echo htmlspecialchars($book['genre']); ?>
                                                    </span>
                                                </td>
                                                <td><span class="badge bg-info-subtle text-dark px-2 py-1"><?php echo $book['year']; ?></span></td>
                                                <td><?php echo number_format($book['pages']); ?></td>
                                                <td>
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <a href="?edit_id=<?php echo $book['id']; ?>" 
                                                           class="btn btn-outline-primary" 
                                                           title="Edit book">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <button type="button" 
                                                                class="btn btn-outline-danger" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#deleteConfirmModal<?php echo $book['id']; ?>"
                                                                title="Delete book">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>

                                            <!-- Delete Confirmation Modal -->
                                            <div class="modal fade" id="deleteConfirmModal<?php echo $book['id']; ?>" tabindex="-1">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content border-0 shadow">
                                                        <div class="modal-header bg-danger text-white">
                                                            <h5 class="modal-title">
                                                                <i class="fas fa-exclamation-triangle me-2"></i>
                                                                Confirm Deletion
                                                            </h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <p>Are you certain you want to permanently delete:</p>
                                                            <div class="alert alert-warning border-0">
                                                                <strong>"<?php echo htmlspecialchars($book['title']); ?>"</strong><br>
                                                                <small class="text-muted">by <?php echo htmlspecialchars($book['author']); ?></small>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                                <i class="fas fa-times me-1"></i>Cancel
                                                            </button>
                                                            <form method="POST" style="display:inline-block;">
                                                                <input type="hidden" name="delete_id" value="<?php echo $book['id']; ?>">
                                                                <button type="submit" class="btn btn-danger">
                                                                    <i class="fas fa-trash me-1"></i>Delete Book
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>