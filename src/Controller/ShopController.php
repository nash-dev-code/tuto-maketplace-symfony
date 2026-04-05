<?php
namespace App\Controller;

use App\Entity\Shop;
use App\Repository\ShopRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Form\ShopFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

final class ShopController extends AbstractController
{
    #[Route('/shop', name: 'app_shop')]
    public function index(Request $request, ShopRepository $shopRepository, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $user = $this->getUser();
        $shops = $shopRepository->findBy(['user' => $user]);

        // Formulaire de création
        $shop = new Shop();
        $createForm = $this->createForm(ShopFormType::class, $shop);
        $createForm->handleRequest($request);

        if ($createForm->isSubmitted() && $createForm->isValid()) {
            $shop->setUser($user);
            $entityManager->persist($shop);
            $entityManager->flush();
            $this->addFlash('success', 'Boutique créée avec succès.');
            return $this->redirectToRoute('app_shop');
        }

        // Formulaires de modification
        $editForms = [];
        foreach ($shops as $s) {
            $editForm = $this->createForm(ShopFormType::class, $s, [
                'action' => $this->generateUrl('app_shop_edit', ['id' => $s->getId()]),
            ]);
            $editForms[$s->getId()] = $editForm->createView();
        }

        return $this->render('shop/index.html.twig', [
            'shops'      => $shops,
            'createForm' => $createForm->createView(),
            'editForms'  => $editForms,
        ]);
    }

    #[Route('/shop/{id}/edit', name: 'app_shop_edit', methods: ['POST'])]
    public function edit(Shop $shop, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        if ($shop->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(ShopFormType::class, $shop);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Boutique modifiée avec succès.');
        }

        return $this->redirectToRoute('app_shop');
    }

    #[Route('/shop/{id}/delete', name: 'app_shop_delete', methods: ['POST'])]
    public function delete(Shop $shop, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        if ($shop->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('delete' . $shop->getId(), $request->request->get('_token'))) {
            $entityManager->remove($shop);
            $entityManager->flush();
            $this->addFlash('success', 'Boutique supprimée avec succès.');
        }

        return $this->redirectToRoute('app_shop');
    }
}