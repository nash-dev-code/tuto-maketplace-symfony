<?php
namespace App\Controller;

use App\Entity\Category;
use App\Entity\SubCategory;
use App\Form\CategoryFormType;
use App\Form\SubCategoryFormType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CategoryController extends AbstractController
{
    #[Route('/categories', name: 'app_category')]
    public function index(
        Request $request,
        CategoryRepository $categoryRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $categories = $categoryRepository->findAll();

        // Formulaire création catégorie
        $category      = new Category();
        $createCatForm = $this->createForm(CategoryFormType::class, $category);
        $createCatForm->handleRequest($request);

        if ($createCatForm->isSubmitted() && $createCatForm->isValid()) {
            $entityManager->persist($category);
            $entityManager->flush();
            $this->addFlash('success', 'Catégorie créée avec succès.');
            return $this->redirectToRoute('app_category');
        }

        // Formulaire création sous-catégorie
        $subCategory   = new SubCategory();
        $createSubForm = $this->createForm(SubCategoryFormType::class, $subCategory, [
            'categories' => $categories,
        ]);
        $createSubForm->handleRequest($request);

        if ($createSubForm->isSubmitted() && $createSubForm->isValid()) {
            $entityManager->persist($subCategory);
            $entityManager->flush();
            $this->addFlash('success', 'Sous-catégorie créée avec succès.');
            return $this->redirectToRoute('app_category');
        }

        // Formulaires edit catégorie
        $editCatForms = [];
        foreach ($categories as $cat) {
            $editCatForms[$cat->getId()] = $this->createForm(CategoryFormType::class, $cat, [
                'action' => $this->generateUrl('app_category_edit', ['id' => $cat->getId()]),
            ])->createView();
        }

        // Formulaires edit sous-catégorie
        $editSubForms = [];
        foreach ($categories as $cat) {
            foreach ($cat->getSubCategories() as $sub) {
                $editSubForms[$sub->getId()] = $this->createForm(SubCategoryFormType::class, $sub, [
                    'categories' => $categories,
                    'action'     => $this->generateUrl('app_subcategory_edit', ['id' => $sub->getId()]),
                ])->createView();
            }
        }

        return $this->render('category/index.html.twig', [
            'categories'    => $categories,
            'createCatForm' => $createCatForm->createView(),
            'createSubForm' => $createSubForm->createView(),
            'editCatForms'  => $editCatForms,
            'editSubForms'  => $editSubForms,
        ]);
    }

    #[Route('/categories/{id}/edit', name: 'app_category_edit', methods: ['POST'])]
    public function editCategory(Category $category, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $form = $this->createForm(CategoryFormType::class, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Catégorie modifiée avec succès.');
        }

        return $this->redirectToRoute('app_category');
    }

    #[Route('/categories/{id}/delete', name: 'app_category_delete', methods: ['POST'])]
    public function deleteCategory(Category $category, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        if ($this->isCsrfTokenValid('delete_cat' . $category->getId(), $request->request->get('_token'))) {
            $entityManager->remove($category);
            $entityManager->flush();
            $this->addFlash('success', 'Catégorie supprimée avec succès.');
        }

        return $this->redirectToRoute('app_category');
    }

    #[Route('/subcategories/{id}/edit', name: 'app_subcategory_edit', methods: ['POST'])]
    public function editSubCategory(SubCategory $subCategory, Request $request, CategoryRepository $categoryRepository, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $categories = $categoryRepository->findAll();
        $form       = $this->createForm(SubCategoryFormType::class, $subCategory, ['categories' => $categories]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Sous-catégorie modifiée avec succès.');
        }

        return $this->redirectToRoute('app_category');
    }

    #[Route('/subcategories/{id}/delete', name: 'app_subcategory_delete', methods: ['POST'])]
    public function deleteSubCategory(SubCategory $subCategory, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        if ($this->isCsrfTokenValid('delete_sub' . $subCategory->getId(), $request->request->get('_token'))) {
            $entityManager->remove($subCategory);
            $entityManager->flush();
            $this->addFlash('success', 'Sous-catégorie supprimée avec succès.');
        }

        return $this->redirectToRoute('app_category');
    }
}